<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$stats = [
    'products' => (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders' => (int)db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'processing' => (int)db()->query("SELECT COUNT(*) FROM orders WHERE status='processing'")->fetchColumn(),
    'revenue' => (float)db()->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('processing','shipped','completed')")->fetchColumn(),
];

$title = 'Admin — Clothify';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1>Dashboard Admin</h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <div class="row g-3">
        <?php foreach (['products' => 'Produk', 'orders' => 'Pesanan', 'processing' => 'Perlu diproses'] as $key => $label): ?>
            <div class="col-md-4">
                <div class="bg-white border p-4">
                    <p><?= h($label) ?></p>
                    <h2><?= $stats[$key] ?></h2>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="bg-white border p-4 mt-3">
        <p>Nilai pesanan terbayar</p>
        <h2><?= money($stats['revenue']) ?></h2>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
