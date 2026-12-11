<?php
require_once __DIR__ . '/includes/functions.php';

$q = db()->prepare('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_active=1');
$q->execute([(int)($_GET['id'] ?? 0)]);
$p = $q->fetch();

if (!$p) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$q = db()->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY id');
$q->execute([$p['id']]);
$variants = $q->fetchAll();

$title = $p['name'] . ' — Clothify';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
    <div class="row g-5">
        <div class="col-md-6">
            <img class="detail-img" src="/<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>">
        </div>
        <div class="col-md-6">
            <p class="eyebrow sage"><?= h($p['category']) ?> / <?= h($p['condition_grade']) ?></p>
            <h1><?= h($p['name']) ?></h1>
            <p class="text-muted"><?= h($p['brand']) ?></p>
            <h2><?= money($p['price']) ?></h2>
            <hr>
            <p><?= nl2br(h($p['description'])) ?></p>
            <p><strong>Catatan kondisi:</strong> <?= h($p['condition_notes']) ?></p>
            <?php if ((user()['role'] ?? '') === 'admin'): ?>
                <a class="btn btn-dark" href="/admin/product-form.php?id=<?= (int)$p['id'] ?>">Edit produk</a>
            <?php else: ?>
                <form method="post" action="/actions/cart-action.php">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="action" value="add">
                    <label class="form-label" for="variant">Ukuran / warna / stok</label>
                    <select required class="form-select mb-3" id="variant" name="variant_id">
                        <option value="">Pilih varian</option>
                        <?php foreach ($variants as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= $v['stock'] ? '' : 'disabled' ?>>
                                <?= h($v['size']) ?> · <?= h($v['color']) ?> · <?= $v['stock'] ?> tersedia<?= $v['stock'] ? '' : ' — SOLD OUT' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-dark btn-lg">Tambah ke Keranjang</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
