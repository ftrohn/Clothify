<?php
require_once __DIR__ . '/includes/functions.php';
$title = 'Clothify — Find your next favorite';
$products = db()->query('SELECT p.*, COALESCE(SUM(v.stock),0) stock FROM products p LEFT JOIN product_variants v ON v.product_id=p.id WHERE p.is_active=1 GROUP BY p.id ORDER BY p.created_at DESC,p.id DESC LIMIT 8')->fetchAll();
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="home-hero container">
        <div class="hero-copy">
            <p class="eyebrow">Thrift finds. Personal style.</p>
            <h1>GOOD FINDS.<br>GREAT <span>STYLE.</span></h1>
            <p class="hero-description">Temukan potongan favorit berikutnya. Pilihan preloved dengan karakter, untuk gaya yang sepenuhnya kamu.</p>
            <a class="btn btn-dark hero-cta" href="/catalog.php">Temukan koleksimu <span aria-hidden="true">↗</span></a>
            <div class="hero-footnote"><span class="tiny-dot"></span> Kurasi thrift · Stok terbatas</div>
        </div>
        <div class="hero-visual">
            <img src="/assets/images/store-editorial.jpg" alt="Ruang toko pakaian dengan koleksi busana di rak" fetchpriority="high">
            <div class="hero-photo-caption"><span>THE CLOTHIFY EDIT</span><a href="/catalog.php" aria-label="Jelajahi koleksi Clothify">↗</a></div>
        </div>
    </section>
    <section class="category-strip" aria-label="Kategori produk">
        <div class="container category-links"><a class="category-all" href="/catalog.php">Semua koleksi ↗</a>
            <?php foreach ($categories as $category): ?>
                <a href="/catalog.php?category=<?= $category['id'] ?>"><?= h($category['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="container collection-section">
        <div class="section-heading">
            <div><p class="eyebrow">Fresh in the collection</p><h2 class="section-title">Baru masuk.</h2></div>
            <a class="text-link" href="/catalog.php">Lihat semua <span aria-hidden="true">↗</span></a>
        </div>
        <div class="row g-4">
            <?php foreach ($products as $product): ?>
            <div class="col-6 col-lg-3">
                <a class="product-card" href="/product.php?id=<?= $product['id'] ?>">
                    <div class="product-media">
                        <img class="product-img" src="/<?= h($product['image']) ?>" alt="<?= h($product['name']) ?>" loading="lazy">
                        <span class="condition-tag"><?= h($product['condition_grade']) ?></span>
                        <?php if (!$product['stock']): ?><span class="sold-tag">SOLD OUT</span><?php endif; ?>
                        <span class="product-open" aria-hidden="true">↗</span>
                    </div>
                    <div class="product-info"><p class="product-brand"><?= h($product['brand']) ?></p><h3><?= h($product['name']) ?></h3><p class="product-price"><?= money($product['price']) ?></p></div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (!$products): ?><p>Koleksi sedang disiapkan. Kunjungi lagi nanti.</p><?php endif; ?>
    </section>
    <section class="container">
        <div class="brand-story">
            <div><p class="eyebrow">Wear it your way</p><h2>PRELOVED.<br>REIMAGINED.</h2></div>
            <div class="story-copy"><p>Setiap barang punya cerita.<br>Sekarang, giliran ceritamu.</p><p class="story-description">Dari kaos sehari-hari sampai jaket vintage. Pilih yang cocok, padukan sesukamu, dan beri kehidupan baru pada pakaian favoritmu.</p><a class="text-link" href="/catalog.php">Cari yang kamu suka ↗</a></div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
