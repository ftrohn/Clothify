<?php
require_once __DIR__ . '/includes/functions.php';

$u = requireCustomer();
$rows = cartRows($u['id']);
$total = 0;
$title = 'Keranjang — Clothify';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5">
    <h1>Keranjang</h1>
    <?php if (!$rows): ?>
        <p>Keranjang masih kosong. <a href="/catalog.php">Lihat katalog</a></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $total += $r['price'] * $r['quantity']; ?>
                        <tr>
                            <td>
                                <img src="/<?= h($r['image']) ?>" width="65" alt="">
                                <?= h($r['name']) ?>
                                <small><?= h($r['size']) ?> / <?= h($r['color']) ?></small>
                                <?php if (!$r['is_active'] || $r['stock'] < $r['quantity']): ?>
                                    <div class="text-danger">Stok berubah; sesuaikan keranjang.</div>
                                <?php endif; ?>
                            </td>
                            <td><?= money($r['price']) ?></td>
                            <td>
                                <form method="post" action="/actions/cart-action.php" class="d-flex gap-1">
                                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="variant_id" value="<?= $r['product_variant_id'] ?>">
                                    <input class="form-control" style="width:75px" type="number" min="1" max="<?= $r['stock'] ?>" name="quantity" value="<?= $r['quantity'] ?>">
                                    <button class="btn btn-outline-dark btn-sm">Ubah</button>
                                </form>
                            </td>
                            <td><?= money($r['price'] * $r['quantity']) ?></td>
                            <td>
                                <form method="post" action="/actions/cart-action.php">
                                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="variant_id" value="<?= $r['product_variant_id'] ?>">
                                    <button class="btn btn-link text-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="text-end">
            <h3>Subtotal <?= money($total) ?></h3>
            <a class="btn btn-dark btn-lg" href="/checkout.php">Checkout →</a>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
