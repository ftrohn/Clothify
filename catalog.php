<?php
require_once __DIR__ . '/includes/functions.php';
$title = 'Koleksi — Clothify';
$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = max(0, (int) ($_GET['category'] ?? 0));
$maxPrice = max(0, (int) ($_GET['max'] ?? 0));
$sql = 'SELECT p.*, c.name category, COALESCE(SUM(v.stock),0) stock FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN product_variants v ON v.product_id=p.id WHERE p.is_active=1';
$parameters = [];
if ($search !== '') {
    $sql .= ' AND p.name LIKE ?';
    $parameters[] = '%' . $search . '%';
}
if ($categoryId) {
    $sql .= ' AND p.category_id=?';
    $parameters[] = $categoryId;
}
if ($maxPrice) {
    $sql .= ' AND p.price<=?';
    $parameters[] = $maxPrice;
}
$sql .= ' GROUP BY p.id ORDER BY p.created_at DESC,p.id DESC';
$query = db()->prepare($sql);
$query->execute($parameters);
$products = $query->fetchAll();
$categories = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<main class="container collection-section">
    <div class="section-heading"><div><p class="eyebrow">Find your next favorite</p><h1 class="section-title">Koleksi pilihan.</h1></div><span class="small text-muted"><?= count($products) ?> produk</span></div>
    <form class="row g-3 mb-5 align-items-end" method="get" role="search">
        <div class="col-md-5"><label class="form-label" for="search">Cari produk</label><input class="form-control" id="search" name="q" placeholder="Jaket vintage, kaos, denim…" value="<?= h($search) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="category">Kategori</label><select class="form-select" id="category" name="category"><option value="">Semua kategori</option>
            <?php foreach ($categories as $category): ?><option value="<?= $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-6 col-md-2"><label class="form-label" for="max">Harga maksimal</label><input class="form-control" id="max" type="number" min="0" name="max" placeholder="Rp" value="<?= $maxPrice ?: '' ?>"></div>
        <div class="col-md-2"><button class="btn btn-dark w-100">Terapkan filter</button></div>
    </form>
    <div class="row g-4">
        <?php foreach ($products as $product): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <a class="product-card" href="/product.php?id=<?= $product['id'] ?>">
                <div class="product-media"><img class="product-img" src="/<?= h($product['image']) ?>" alt="<?= h($product['name']) ?>" loading="lazy"><span class="condition-tag"><?= h($product['condition_grade']) ?></span>
                    <?php if (!$product['stock']): ?><span class="sold-tag">SOLD OUT</span><?php endif; ?>
                    <span class="product-open" aria-hidden="true">↗</span>
                </div>
                <div class="product-info"><p class="product-brand"><?= h($product['category']) ?> · <?= h($product['brand']) ?></p><h3><?= h($product['name']) ?></h3><p class="product-price"><?= money($product['price']) ?></p></div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (!$products): ?><div class="py-5 text-center"><h2>Belum ketemu yang cocok?</h2><p class="text-muted">Coba kata kunci lain atau perluas pilihan harga.</p><a class="btn btn-outline-dark" href="/catalog.php">Lihat semua koleksi</a></div><?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
