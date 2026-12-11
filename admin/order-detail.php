<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = postString('action', 20);

    if ($action === 'ship') {
        $courier = postString('courier', 100);
        $tracking = postString('tracking_number', 100);
        if ($courier && $tracking) {
            $q = db()->prepare("UPDATE orders SET status='shipped',courier=?,tracking_number=?,shipped_at=NOW() WHERE id=? AND status='processing' AND EXISTS(SELECT 1 FROM payments WHERE order_id=orders.id AND status='paid')");
            $q->execute([$courier, $tracking, $id]);
            flash(
                $q->rowCount() ? 'Pengiriman tersimpan.' : 'Pesanan harus sudah dibayar dan diproses.',
                $q->rowCount() ? 'success' : 'danger'
            );
        } else {
            flash('Isi ekspedisi dan resi.', 'danger');
        }
    } elseif ($action === 'complete') {
        $q = db()->prepare("UPDATE orders SET status='completed',completed_at=NOW() WHERE id=? AND status='shipped' AND EXISTS(SELECT 1 FROM payments WHERE order_id=orders.id AND status='paid')");
        $q->execute([$id]);
        flash(
            $q->rowCount() ? 'Pesanan diselesaikan.' : 'Status tidak dapat diubah.',
            $q->rowCount() ? 'success' : 'danger'
        );
    }

    go('/admin/order-detail.php?id=' . $id);
}

$q = db()->prepare('SELECT o.*,u.name customer,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?');
$q->execute([$id]);
$o = $q->fetch();
if (!$o) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$q = db()->prepare('SELECT * FROM order_items WHERE order_id=?');
$q->execute([$id]);
$items = $q->fetchAll();

$q = db()->prepare('SELECT * FROM payments WHERE order_id=? ORDER BY id DESC');
$q->execute([$id]);
$payments = $q->fetchAll();

$title = 'Detail Pesanan — Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1><?= h($o['order_number']) ?></h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <p><?= h($o['customer']) ?> (<?= h($o['email']) ?>) · <?= h(orderStatusLabel($o['status'])) ?></p>
    <p>
        <?= h($o['recipient_name']) ?> · <?= h($o['recipient_phone']) ?><br>
        <?= nl2br(h($o['shipping_address'])) ?><br>
        <?= h($o['city']) ?>, <?= h($o['province']) ?> <?= h($o['postal_code']) ?>
    </p>

    <table class="table">
        <tr>
            <th>Produk</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
        </tr>
        <?php foreach ($items as $i): ?>
            <tr>
                <td><?= h($i['product_name']) ?> · <?= h($i['size']) ?> / <?= h($i['color']) ?></td>
                <td><?= $i['quantity'] ?></td>
                <td><?= money($i['subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h3>Total <?= money($o['total']) ?></h3>

    <h3 class="mt-5">Pembayaran</h3>
    <table class="table">
        <tr>
            <th>ID Midtrans</th>
            <th>Status</th>
            <th>Waktu</th>
        </tr>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td><?= h($p['midtrans_order_id']) ?></td>
                <td><?= h($p['status']) ?></td>
                <td><?= h($p['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($o['status'] === 'processing'): ?>
        <h3 class="mt-5">Tandai Dikirim</h3>
        <form method="post" class="row g-2">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="ship">
            <div class="col-md-5">
                <input required class="form-control" name="courier" placeholder="Ekspedisi">
            </div>
            <div class="col-md-5">
                <input required class="form-control" name="tracking_number" placeholder="Nomor resi">
            </div>
            <div class="col-md-2">
                <button class="btn btn-dark w-100">Kirim</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($o['status'] === 'shipped'): ?>
        <p>Ekspedisi <?= h($o['courier']) ?> · Resi <?= h($o['tracking_number']) ?></p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="complete">
            <button class="btn btn-outline-dark">Tandai Selesai</button>
        </form>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
