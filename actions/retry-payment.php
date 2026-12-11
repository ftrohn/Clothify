<?php
require_once __DIR__ . '/../includes/orders.php';

$u = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

checkCsrf();
$id = (int)($_POST['id'] ?? 0);

try {
    renewOrder($id, $u['id']);
    go('/payment.php?id=' . $id);
} catch (Throwable $e) {
    flash($e instanceof RuntimeException ? $e->getMessage() : 'Pemesanan ulang gagal.', 'danger');
    go('/order-detail.php?id=' . $id);
}
