<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = postString('action', 20);
    $id = (int)($_POST['id'] ?? 0);
    $name = postString('name', 50);

    if ($action === 'save' && $name) {
        try {
            $slug = slug($name);
            if ($id) {
                $q = db()->prepare('UPDATE categories SET name=?,slug=? WHERE id=?');
                $q->execute([$name, $slug, $id]);
            } else {
                $q = db()->prepare('INSERT INTO categories(name,slug) VALUES(?,?)');
                $q->execute([$name, $slug]);
            }
            flash('Kategori tersimpan.', 'success');
            go('/admin/categories.php');
        } catch (PDOException $e) {
            $error = 'Nama atau slug kategori sudah digunakan.';
        }
    }
}

$rows = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$title = 'Kategori — Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1>Kategori</h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="row g-2 mb-4">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="action" value="save">
        <div class="col-md-8">
            <input required maxlength="50" class="form-control" name="name" placeholder="Nama kategori baru">
        </div>
        <div class="col-md-4">
            <button class="btn btn-dark w-100">Tambah kategori</button>
        </div>
    </form>
    <table class="table">
        <tr>
            <th>Nama</th>
            <th>Slug</th>
            <th>Ubah</th>
        </tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['name']) ?></td>
                <td><?= h($r['slug']) ?></td>
                <td>
                    <form method="post" class="d-flex gap-2">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <input required class="form-control" maxlength="50" name="name" value="<?= h($r['name']) ?>">
                        <button class="btn btn-outline-dark">Simpan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p class="small text-muted">Kategori dengan produk tetap dipertahankan demi riwayat data.</p>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
