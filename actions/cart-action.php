<?php
require_once __DIR__ . '/../includes/functions.php';

$u = requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

checkCsrf();
$action = postString('action', 20);
$variant = (int)($_POST['variant_id'] ?? 0);
$cart = cartId($u['id']);

if ($action === 'add') {
    $q = db()->prepare('SELECT v.stock,p.is_active FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=?');
    $q->execute([$variant]);
    $v = $q->fetch();

    if (!$v || !$v['is_active'] || $v['stock'] < 1) {
        flash('Barang tidak tersedia.', 'danger');
        go('/cart.php');
    }

    $q = db()->prepare('SELECT quantity FROM cart_items WHERE cart_id=? AND product_variant_id=?');
    $q->execute([$cart, $variant]);
    $new = (int)$q->fetchColumn() + 1;

    if ($new > (int)$v['stock']) {
        flash('Jumlah melebihi stok tersedia.', 'danger');
        go('/cart.php');
    }

    db()->prepare('INSERT INTO cart_items(cart_id,product_variant_id,quantity) VALUES(?,?,1) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)+cart_items.quantity')
        ->execute([$cart, $variant]);
    flash('Produk masuk keranjang.', 'success');
} elseif ($action === 'remove') {
    db()->prepare('DELETE FROM cart_items WHERE cart_id=? AND product_variant_id=?')
        ->execute([$cart, $variant]);
} elseif ($action === 'update') {
    $quantity = (int)($_POST['quantity'] ?? 0);
    $q = db()->prepare('SELECT v.stock,p.is_active FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=?');
    $q->execute([$variant]);
    $v = $q->fetch();

    if ($quantity < 1 || !$v || !$v['is_active'] || $quantity > (int)$v['stock']) {
        flash('Jumlah tidak valid atau stok berubah.', 'danger');
        go('/cart.php');
    }

    db()->prepare('UPDATE cart_items SET quantity=? WHERE cart_id=? AND product_variant_id=?')
        ->execute([$quantity, $cart, $variant]);
}

go('/cart.php');
