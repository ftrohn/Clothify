<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$rows = db()->query(
    "SELECT o.*, u.name AS customer,
            COALESCE((
                SELECT status
                FROM payments
                WHERE order_id = o.id
                ORDER BY id DESC
                LIMIT 1
            ), '-') AS payment_status
     FROM orders o
     JOIN users u ON u.id = o.user_id
     ORDER BY o.id DESC"
)->fetchAll();

$title = 'Pesanan — Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1>Pesanan</h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <div class="table-responsive">
        <table class="table">
            <tr>
                <th>Nomor</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status</th>
                <th></th>
            </tr>
            <?php foreach ($rows as $o): ?>
                <tr>
                    <td><?= h($o['order_number']) ?><br><small><?= h($o['created_at']) ?></small></td>
                    <td><?= h($o['customer']) ?></td>
                    <td><?= money($o['total']) ?></td>
                    <td><?= h($o['payment_status']) ?></td>
                    <td><?= h(orderStatusLabel($o['status'])) ?></td>
                    <td><a href="/admin/order-detail.php?id=<?= $o['id'] ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
