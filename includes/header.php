<?php
require_once __DIR__ . '/functions.php';
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#243a2d">
    <title><?= h($title ?? 'Clothify Thrift') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Archivo+Black&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css?v=2" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main-content">Lewati ke konten</a>
<div class="announcement">Curated preloved. Dibuat untuk cerita berikutnya.</div>
<nav class="navbar navbar-expand-lg site-nav sticky-top" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand" href="/" aria-label="Clothify beranda">clothify<span>®</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
        <div id="nav" class="collapse navbar-collapse">
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="/">Beranda</a>
                <a class="nav-link <?= $currentPage === 'catalog.php' ? 'active' : '' ?>" href="/catalog.php">Koleksi</a>
                <?php if (user()): ?>
                    <?php if (user()['role'] === 'customer'): ?>
                    <a class="nav-link" href="/cart.php">Keranjang ↗</a>
                    <a class="nav-link" href="/orders.php">Pesanan</a><?php endif; ?>
                    <?php if (user()['role'] === 'admin'): ?><a class="nav-link" href="/admin/">Admin</a><?php endif; ?>
                    <form method="post" action="/logout.php">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                        <button class="btn btn-sm btn-outline-dark">Keluar</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="/login.php">Masuk</a>
                    <a class="btn btn-sm btn-dark" href="/register.php">Gabung Clothify ↗</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<div id="main-content" tabindex="-1"></div>
<?php if (isset($_SESSION['flash'])):
    [$message, $kind] = $_SESSION['flash'];
    unset($_SESSION['flash']);
?>
<div class="container mt-3"><div class="alert alert-<?= h($kind) ?>" role="status"><?= h($message) ?></div></div>
<?php endif; ?>
