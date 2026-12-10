<?php
require_once __DIR__.'/includes/orders.php';$u=requireCustomer();$id=(int)($_GET['id']??0);
$q=db()->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');$q->execute([$id,$u['id']]);$order=$q->fetch();
if(!$order){http_response_code(404);exit('Pesanan tidak ditemukan.');}
$token='';$error='';
if($order['status']==='pending_payment'){try{$token=createSnap($id);}catch(Throwable $e){$error=$e->getMessage();}}
$title='Pembayaran — Clothify';require __DIR__.'/includes/header.php';
?><main class="container py-5" style="max-width:700px"><p class="eyebrow sage">Pembayaran</p><h1>Pesanan <?=h($order['order_number'])?></h1><p>Total <strong><?=money($order['total'])?></strong></p><p>Reservasi sampai <?=h($order['reservation_expires_at'])?> (waktu server).</p>
<?php if($error):?><div class="alert alert-danger"><?=h($error)?></div><?php endif;?>
<?php if($token):?><button class="btn btn-dark btn-lg" id="pay">Bayar dengan Midtrans</button><p class="mt-3 small text-muted">Status pesanan hanya diperbarui setelah server memverifikasi pembayaran.</p>
<script src="<?=defined('MIDTRANS_IS_PRODUCTION')&&MIDTRANS_IS_PRODUCTION?'https://app.midtrans.com':'https://app.sandbox.midtrans.com'?>/snap/snap.js" data-client-key="<?=h(MIDTRANS_CLIENT_KEY)?>"></script>
<script>document.getElementById('pay').onclick=()=>snap.pay(<?=json_encode($token,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>,{onSuccess:()=>location.href='/order-detail.php?id=<?=$id?>',onPending:()=>location.href='/order-detail.php?id=<?=$id?>',onError:()=>location.href='/order-detail.php?id=<?=$id?>',onClose:()=>{}});</script>
<?php elseif($order['status']==='cancelled'):?><p>Reservasi sebelumnya berakhir. Stok akan diperiksa lagi sebelum mencoba pembayaran pada pesanan yang sama.</p><form method="post" action="/actions/retry-payment.php"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="id" value="<?=$id?>"><button class="btn btn-dark">Coba bayar lagi</button></form>
<?php else:?><p>Status: <?=h(orderStatusLabel($order['status']))?></p><?php endif;?>
<a href="/order-detail.php?id=<?=$id?>" class="d-block mt-4">Lihat detail pesanan</a></main><?php require __DIR__.'/includes/footer.php';?>
