<?php
require_once __DIR__ . '/../includes/functions.php';

$u = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

checkCsrf();
$id = (int)($_POST['id'] ?? 0);
$q = db()->prepare("UPDATE orders SET status='completed',completed_at=NOW() WHERE id=? AND user_id=? AND status='shipped'");
$q->execute([$id, $u['id']]);

flash(
    $q->rowCount() ? 'Pesanan selesai. Terima kasih!' : 'Status pesanan tidak dapat diubah.',
    $q->rowCount() ? 'success' : 'danger'
);
go('/order-detail.php?id=' . $id);
