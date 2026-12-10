<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../includes/orders.php';
$orderIds = db()->query("SELECT DISTINCT order_id FROM payments WHERE status='pending'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($orderIds as $orderId) {
    try {
        syncOrderPayment((int) $orderId);
        $query = db()->prepare('SELECT status FROM orders WHERE id=?');
        $query->execute([$orderId]);
        echo 'Order ' . $orderId . ': ' . $query->fetchColumn() . PHP_EOL;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Order ' . $orderId . ': ' . $error->getMessage() . PHP_EOL);
        exit(1);
    }
}
