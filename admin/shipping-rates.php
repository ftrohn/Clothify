<?php
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = postString('action', 20);
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle' && $id) {
        db()->prepare('UPDATE shipping_rates SET is_active=1-is_active WHERE id=?')->execute([$id]);
        go('/admin/shipping-rates.php');
    }

    if ($action === 'save') {
        $province = postString('province', 50);
        $cost = filter_var($_POST['shipping_cost'] ?? null, FILTER_VALIDATE_FLOAT);

        if (!$province || $cost === false || $cost < 0) {
            $error = 'Provinsi atau biaya tidak valid.';
        } else {
            try {
                if ($id) {
                    $q = db()->prepare('UPDATE shipping_rates SET province=?,shipping_cost=? WHERE id=?');
                    $q->execute([$province, $cost, $id]);
                } else {
                    $q = db()->prepare('INSERT INTO shipping_rates(province,shipping_cost) VALUES(?,?)');
                    $q->execute([$province, $cost]);
                }
                flash('Tarif tersimpan.', 'success');
                go('/admin/shipping-rates.php');
            } catch (PDOException $e) {
                $error = 'Provinsi sudah ada.';
            }
        }
    }
}

$rows = db()->query('SELECT * FROM shipping_rates ORDER BY province')->fetchAll();
$title = 'Ongkir — Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="container py-5">
    <h1>Tarif Ongkir</h1>
    <?php require __DIR__ . '/_nav.php'; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="row g-2 mb-4">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="action" value="save">
        <div class="col">
            <input required class="form-control" maxlength="50" name="province" placeholder="Provinsi">
        </div>
        <div class="col">
            <input required type="number" min="0" step="100" class="form-control" name="shipping_cost" placeholder="Biaya">
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">Tambah</button>
        </div>
    </form>
    <table class="table">
        <tr>
            <th>Provinsi</th>
            <th>Biaya</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td colspan="2">
                    <form id="rate<?= $r['id'] ?>" method="post" class="d-flex gap-2">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <input class="form-control" maxlength="50" name="province" value="<?= h($r['province']) ?>">
                        <input type="number" min="0" step="100" class="form-control" name="shipping_cost" value="<?= h($r['shipping_cost']) ?>">
                    </form>
                </td>
                <td><?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?></td>
                <td>
                    <button form="rate<?= $r['id'] ?>" class="btn btn-outline-dark btn-sm">Simpan</button>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
