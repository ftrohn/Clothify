<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/midtrans.php';

/**
 * Membuat pesanan baru dari keranjang user, memotong stok, dan mengosongkan keranjang dalam transaksi database.
 */
function createOrder(int $userId, array $data): int
{
    $db = db();
    $db->beginTransaction();

    try {
        $q = $db->prepare('SELECT * FROM shipping_rates WHERE id=? AND is_active=1');
        $q->execute([(int)$data['shipping_rate_id']]);
        $rate = $q->fetch();
        if (!$rate) {
            throw new RuntimeException('Tarif ongkir tidak tersedia.');
        }

        $cart = cartId($userId);
        $q = $db->prepare('SELECT ci.product_variant_id,ci.quantity FROM cart_items ci WHERE ci.cart_id=? ORDER BY ci.product_variant_id FOR UPDATE');
        $q->execute([$cart]);
        $items = $q->fetchAll();
        if (!$items) {
            throw new RuntimeException('Keranjang kosong.');
        }

        $lines = [];
        $subtotal = 0;
        $v = $db->prepare('SELECT v.*,p.name,p.price,p.is_active FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? FOR UPDATE');

        foreach ($items as $item) {
            $v->execute([$item['product_variant_id']]);
            $row = $v->fetch();
            if (!$row || !$row['is_active'] || $row['stock'] < $item['quantity']) {
                throw new RuntimeException('Stok ' . $row['name'] . ' tidak mencukupi.');
            }
            $row['quantity'] = (int)$item['quantity'];
            $row['line_total'] = (float)$row['price'] * $row['quantity'];
            $lines[] = $row;
            $subtotal += $row['line_total'];
        }

        $number = 'CL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        $expires = date('Y-m-d H:i:s', time() + 15 * 60);

        $q = $db->prepare(
            "INSERT INTO orders (
                user_id, shipping_rate_id, order_number, recipient_name, recipient_phone,
                shipping_address, city, province, postal_code, subtotal, shipping_cost,
                total, reservation_expires_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $q->execute([
            $userId,
            $rate['id'],
            $number,
            $data['recipient_name'],
            $data['recipient_phone'],
            $data['shipping_address'],
            $data['city'],
            $rate['province'],
            $data['postal_code'],
            $subtotal,
            $rate['shipping_cost'],
            $subtotal + (float)$rate['shipping_cost'],
            $expires,
        ]);
        $orderId = (int)$db->lastInsertId();

        $deduct = $db->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');
        $insert = $db->prepare(
            'INSERT INTO order_items (
                order_id, product_variant_id, product_name, size, color,
                quantity, unit_price, subtotal
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($lines as $line) {
            $deduct->execute([$line['quantity'], $line['id'], $line['quantity']]);
            if ($deduct->rowCount() !== 1) {
                throw new RuntimeException('Stok berubah.');
            }
            $insert->execute([
                $orderId,
                $line['id'],
                $line['name'],
                $line['size'],
                $line['color'],
                $line['quantity'],
                $line['price'],
                $line['line_total'],
            ]);
        }

        $db->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cart]);
        $db->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/**
 * Mengembalikan stok produk dari pesanan yang masih berstatus pending_payment lalu membatalkannya.
 */
function releaseOrderStock(PDO $db, int $orderId): void
{
    $q = $db->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');
    $q->execute([$orderId]);
    $status = $q->fetchColumn();
    if ($status !== 'pending_payment') {
        return;
    }

    $q = $db->prepare('SELECT product_variant_id,quantity FROM order_items WHERE order_id=?');
    $q->execute([$orderId]);
    $restore = $db->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?');
    foreach ($q->fetchAll() as $item) {
        $restore->execute([$item['quantity'], $item['product_variant_id']]);
    }

    $db->prepare("UPDATE orders SET status='cancelled' WHERE id=?")->execute([$orderId]);
}

/**
 * Memesan ulang pesanan yang dibatalkan dengan mengunci dan memotong stok kembali serta memperpanjang waktu reservasi.
 */
function renewOrder(int $orderId, int $userId): void
{
    $db = db();
    $db->beginTransaction();

    try {
        $q = $db->prepare('SELECT status FROM orders WHERE id=? AND user_id=? FOR UPDATE');
        $q->execute([$orderId, $userId]);
        $status = $q->fetchColumn();
        if ($status !== 'cancelled') {
            throw new RuntimeException('Pesanan tidak dapat dipesan ulang.');
        }

        $q = $db->prepare("SELECT COUNT(*) FROM payments WHERE order_id=? AND status IN ('pending','paid')");
        $q->execute([$orderId]);
        if ((int)$q->fetchColumn()) {
            throw new RuntimeException('Status pembayaran belum final.');
        }

        $q = $db->prepare('SELECT product_variant_id,quantity FROM order_items WHERE order_id=? ORDER BY product_variant_id');
        $q->execute([$orderId]);
        $items = $q->fetchAll();

        $lock = $db->prepare('SELECT v.stock,p.is_active FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? FOR UPDATE');
        $deduct = $db->prepare('UPDATE product_variants SET stock=stock-? WHERE id=? AND stock>=?');

        foreach ($items as $item) {
            $lock->execute([$item['product_variant_id']]);
            $variant = $lock->fetch();
            if (!$variant || !$variant['is_active'] || $variant['stock'] < $item['quantity']) {
                throw new RuntimeException('Stok produk tidak tersedia untuk pemesanan ulang.');
            }
            $deduct->execute([$item['quantity'], $item['product_variant_id'], $item['quantity']]);
        }

        $db->prepare("UPDATE orders SET status='pending_payment',reservation_expires_at=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?")
            ->execute([$orderId]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/**
 * Menerapkan status pembayaran dari Midtrans ke tabel payments dan memperbarui status pesanan terkait.
 */
function applyPaymentStatus(int $paymentId, array $remote): void
{
    $db = db();
    $db->beginTransaction();

    try {
        $q = $db->prepare(
            'SELECT p.*, o.total, o.status AS order_status
             FROM payments p
             JOIN orders o ON o.id = p.order_id
             WHERE p.id = ?
             FOR UPDATE'
        );
        $q->execute([$paymentId]);
        $pay = $q->fetch();
        if (!$pay) {
            throw new RuntimeException('Pembayaran tidak ditemukan.');
        }

        if (($remote['order_id'] ?? '') !== $pay['midtrans_order_id'] || abs((float)($remote['gross_amount'] ?? -1) - (float)$pay['amount']) > 0.01) {
            throw new RuntimeException('Identitas atau nominal pembayaran tidak cocok.');
        }

        $state = $remote['transaction_status'] ?? '';
        $fraud = $remote['fraud_status'] ?? 'accept';

        if (in_array($state, ['settlement', 'capture'], true) && $fraud === 'accept') {
            if ($pay['order_status'] === 'cancelled') {
                throw new RuntimeException('Pembayaran berhasil untuk reservasi yang sudah dibatalkan; perlu penanganan manual.');
            }
            $db->prepare("UPDATE payments SET status='paid',paid_at=COALESCE(paid_at,NOW()),payment_method=?,midtrans_transaction_id=? WHERE id=?")
                ->execute([$remote['payment_type'] ?? null, $remote['transaction_id'] ?? null, $paymentId]);
            $db->prepare("UPDATE orders SET status='processing' WHERE id=? AND status='pending_payment'")
                ->execute([$pay['order_id']]);
        } elseif (in_array($state, ['refund', 'partial_refund'], true)) {
            $db->prepare("UPDATE payments SET status='refunded' WHERE id=? AND status='paid'")
                ->execute([$paymentId]);
        } elseif (in_array($state, ['expire', 'cancel', 'deny', 'failure'], true)) {
            if ($pay['status'] !== 'paid') {
                $new = $state === 'expire' ? 'expired' : 'failed';
                $db->prepare('UPDATE payments SET status=? WHERE id=?')->execute([$new, $paymentId]);

                $other = $db->prepare("SELECT COUNT(*) FROM payments WHERE order_id=? AND id<>? AND status IN ('pending','paid')");
                $other->execute([$pay['order_id'], $paymentId]);
                if (!(int)$other->fetchColumn() && strtotime($pay['expires_at']) <= time()) {
                    releaseOrderStock($db, (int)$pay['order_id']);
                }
            }
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/**
 * Membuat atau mengambil Snap token Midtrans untuk pembayaran pesanan yang masih aktif.
 */
function createSnap(int $orderId): string
{
    $db = db();
    $q = $db->prepare('SELECT o.*,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?');
    $q->execute([$orderId]);
    $order = $q->fetch();

    if (!$order || $order['status'] !== 'pending_payment' || strtotime($order['reservation_expires_at']) <= time()) {
        throw new RuntimeException('Reservasi sudah tidak aktif.');
    }

    $q = $db->prepare("SELECT * FROM payments WHERE order_id=? AND status='pending' ORDER BY id DESC LIMIT 1");
    $q->execute([$orderId]);
    $existing = $q->fetch();
    if ($existing && $existing['snap_token']) {
        return $existing['snap_token'];
    }

    if ($existing) {
        $payment = $existing;
    } else {
        $q = $db->prepare('SELECT COALESCE(MAX(id),0)+1 FROM payments WHERE order_id=?');
        $q->execute([$orderId]);
        $attempt = (int)$q->fetchColumn();
        $midId = $order['order_number'] . '-P' . $attempt;

        $q = $db->prepare('INSERT INTO payments(order_id,midtrans_order_id,amount,expires_at) VALUES(?,?,?,?)');
        $q->execute([$orderId, $midId, $order['total'], $order['reservation_expires_at']]);
        $payment = ['id' => (int)$db->lastInsertId(), 'midtrans_order_id' => $midId];
    }

    $remaining = max(1, (int)floor((strtotime($order['reservation_expires_at']) - time()) / 60));
    $result = midtransRequest('POST', '/snap/v1/transactions', [
        'transaction_details' => [
            'order_id' => $payment['midtrans_order_id'],
            'gross_amount' => (int)$order['total'],
        ],
        'customer_details' => [
            'first_name' => $order['recipient_name'],
            'email' => $order['email'],
            'phone' => $order['recipient_phone'],
        ],
        'expiry' => [
            'unit' => 'minute',
            'duration' => $remaining,
        ],
    ]);

    if (empty($result['token'])) {
        throw new RuntimeException('Snap token tidak diterima.');
    }

    $db->prepare('UPDATE payments SET snap_token=? WHERE id=?')->execute([$result['token'], $payment['id']]);
    return $result['token'];
}

/**
 * Menyinkronkan status pembayaran yang masih pending dengan API Midtrans.
 */
function syncOrderPayment(int $orderId): void
{
    $query = db()->prepare("SELECT id, midtrans_order_id FROM payments WHERE order_id=? AND status='pending' ORDER BY id");
    $query->execute([$orderId]);

    foreach ($query->fetchAll() as $payment) {
        try {
            $remote = midtransStatus($payment['midtrans_order_id']);
        } catch (RuntimeException $error) {
            // Snap yang belum memilih metode bayar belum memiliki status transaksi.
            if (str_contains($error->getMessage(), 'HTTP 404')) {
                continue;
            }
            throw $error;
        }
        applyPaymentStatus((int)$payment['id'], $remote);
    }
}
