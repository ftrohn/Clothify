<?php
require_once __DIR__ . '/includes/functions.php';

$u = requireCustomer();
$q = db()->prepare(
    'SELECT o.*, p.status AS payment_status
     FROM orders o
     LEFT JOIN payments p ON p.id = (
         SELECT MAX(id)
         FROM payments
         WHERE order_id = o.id
     )
     WHERE o.user_id = ?
     ORDER BY o.id DESC'
);
$q->execute([$u['id']]);
$rows = $q->fetchAll();

$title = 'Pesanan — Clothify';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
    <h1>Riwayat Pesanan</h1>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Nomor / tanggal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Pengiriman</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $o): ?>
                    <tr>
                        <td><?= h($o['order_number']) ?><br><small><?= h($o['created_at']) ?></small></td>
                        <td><?= money($o['total']) ?></td>
                        <td><?= h($o['payment_status'] ?? '-') ?></td>
                        <td><?= h(orderStatusLabel($o['status'])) ?></td>
                        <td><?= h($o['courier'] ?? '-') ?> / <?= h($o['tracking_number'] ?? '-') ?></td>
                        <td><a href="/order-detail.php?id=<?= $o['id'] ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$rows): ?>
        <p>Belum ada pesanan.</p>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
