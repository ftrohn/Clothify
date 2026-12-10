<?php
require_once __DIR__.'/includes/functions.php';$u=requireCustomer();$id=(int)($_GET['id']??0);
$q=db()->prepare('SELECT o.*,p.status payment_status FROM orders o LEFT JOIN payments p ON p.id=(SELECT MAX(id) FROM payments WHERE order_id=o.id) WHERE o.id=? AND o.user_id=?');$q->execute([$id,$u['id']]);$o=$q->fetch();
if(!$o){http_response_code(404);exit('Pesanan tidak ditemukan.');}
$q=db()->prepare('SELECT * FROM order_items WHERE order_id=?');$q->execute([$id]);$items=$q->fetchAll();
$title='Detail Pesanan — Clothify';require __DIR__.'/includes/header.php';
?><main class="container py-5"><h1><?=h($o['order_number'])?></h1><p><?=h(orderStatusLabel($o['status']))?> · Pembayaran: <?=h($o['payment_status']??'-')?></p>
<?php require __DIR__.'/includes/payment-check.php'; ?><div class="row g-4"><div class="col-md-7"><table class="table"><thead><tr><th>Produk</th><th>Jumlah</th><th>Subtotal</th></tr></thead><tbody>
<?php foreach($items as $i):?><tr><td><?=h($i['product_name'])?> · <?=h($i['size'])?> / <?=h($i['color'])?></td><td><?=$i['quantity']?></td><td><?=money($i['subtotal'])?></td></tr><?php endforeach;?></tbody></table>
<p>Subtotal <?=money($o['subtotal'])?> · Ongkir <?=money($o['shipping_cost'])?></p><h3>Total <?=money($o['total'])?></h3></div>
<div class="col-md-5"><h3>Pengiriman</h3><p><?=h($o['recipient_name'])?> · <?=h($o['recipient_phone'])?><br><?=nl2br(h($o['shipping_address']))?><br><?=h($o['city'])?>, <?=h($o['province'])?> <?=h($o['postal_code'])?></p><p>Ekspedisi: <?=h($o['courier']??'-')?><br>Resi: <?=h($o['tracking_number']??'-')?></p>
<?php if($o['status']==='shipped'):?><form method="post" action="/actions/confirm-received.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=$id?>"><button class="btn btn-dark">Pesanan Diterima</button></form><?php endif;?>
<?php if($o['status']==='pending_payment'&&strtotime($o['reservation_expires_at'])>time()):?><a class="btn btn-outline-dark mt-2" href="/payment.php?id=<?=$id?>">Lanjutkan pembayaran</a><?php endif;?>
<?php if($o['status']==='cancelled'):?><a class="btn btn-outline-dark mt-2" href="/payment.php?id=<?=$id?>">Coba bayar lagi</a><?php endif;?></div></div></main><?php require __DIR__.'/includes/footer.php';?>
