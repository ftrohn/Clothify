<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/orders.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$user = requireCustomer();
checkCsrf();
$orderId = (int) ($_POST['id'] ?? 0);
$query = db()->prepare('SELECT status FROM orders WHERE id=? AND user_id=?');
$query->execute([$orderId, $user['id']]);
$status = $query->fetchColumn();
if ($status === false) {
    http_response_code(404);
    echo json_encode(['message' => 'Pesanan tidak ditemukan.']);
    exit;
}
try {
    syncOrderPayment($orderId);
    $query->execute([$orderId, $user['id']]);
    $status = $query->fetchColumn();
    echo json_encode(['status' => $status, 'message' => $status === 'pending_payment' ? 'Pembayaran masih menunggu konfirmasi. Status diperiksa lagi secara otomatis.' : 'Status pembayaran diperbarui.']);
} catch (Throwable $error) {
    error_log('Payment status sync: ' . $error->getMessage());
    http_response_code(502);
    echo json_encode(['message' => 'Status belum dapat diperiksa. Coba lagi sebentar.']);
}
