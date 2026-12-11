<?php
require_once __DIR__ . '/../includes/orders.php';

$u = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

checkCsrf();
if (!midtransReady()) {
    flash('Konfigurasi Midtrans belum tersedia.', 'danger');
    go('/checkout.php');
}

$data = [];
foreach (['recipient_name' => 100, 'recipient_phone' => 20, 'shipping_address' => 1000, 'city' => 80, 'postal_code' => 12] as $key => $max) {
    $data[$key] = postString($key, $max);
}
$data['shipping_rate_id'] = (int)($_POST['shipping_rate_id'] ?? 0);

if (
    in_array('', $data, true) ||
    !preg_match('/^[0-9+ ()-]{8,20}$/', $data['recipient_phone']) ||
    !preg_match('/^[0-9]{4,10}$/', $data['postal_code'])
) {
    flash('Data pengiriman tidak valid.', 'danger');
    go('/checkout.php');
}

try {
    $id = createOrder($u['id'], $data);
    go('/payment.php?id=' . $id);
} catch (Throwable $e) {
    flash($e instanceof RuntimeException ? $e->getMessage() : 'Checkout gagal. Coba lagi.', 'danger');
    go('/checkout.php');
}
