<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $id = (int)($_POST['id'] ?? 0);
    db()->prepare('UPDATE products SET is_active=1-is_active WHERE id=?')->execute([$id]);
    go('/admin/products.php');
}

$rows = db()->query(
    'SELECT p.*, c.name AS category, COALESCE(SUM(v.stock), 0) AS stock
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN product_variants v ON v.product_id = p.id
     GROUP BY p.id
     ORDER BY p.id DESC'
)->fetchAll();
$title = 'Produk — Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1>Produk</h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <a class="btn btn-dark mb-3" href="/admin/product-form.php">Tambah produk</a>
    <div class="table-responsive">
        <table class="table align-middle">
            <tr>
                <th>Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th></th>
            </tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><img src="/<?= h($r['image']) ?>" width="45" alt=""> <?= h($r['name']) ?></td>
                    <td><?= h($r['category']) ?></td>
                    <td><?= money($r['price']) ?></td>
                    <td><?= $r['stock'] ?></td>
                    <td><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></td>
                    <td>
                        <a class="btn btn-outline-dark btn-sm" href="/admin/product-form.php?id=<?= $r['id'] ?>">Edit</a>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button class="btn btn-outline-secondary btn-sm"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
