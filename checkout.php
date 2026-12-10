<?php
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/config/midtrans.php';
$u=requireCustomer();$rows=cartRows($u['id']);if(!$rows)go('/cart.php');
$rates=db()->query('SELECT * FROM shipping_rates WHERE is_active=1 ORDER BY province')->fetchAll();
$subtotal=array_reduce($rows,fn($s,$r)=>$s+$r['price']*$r['quantity'],0);
$title='Checkout — Clothify';require __DIR__.'/includes/header.php';
?>
<main class="container py-5"><h1>Checkout</h1>
<?php if(!midtransReady()):?><div class="alert alert-warning">Pembayaran belum tersedia: kunci Midtrans Sandbox perlu diatur.</div><?php endif;?>
<div class="row g-5"><div class="col-lg-7"><form method="post" action="/actions/checkout-action.php">
<input type="hidden" name="csrf" value="<?=h(csrf())?>">
<?php foreach(['recipient_name'=>'Nama penerima','recipient_phone'=>'Nomor telepon','shipping_address'=>'Alamat lengkap','city'=>'Kota','postal_code'=>'Kode pos'] as $key=>$label):?>
<label class="form-label mt-3"><?=h($label)?></label>
<?php if($key==='shipping_address'):?><textarea required class="form-control" name="<?=$key?>"></textarea>
<?php else:?><input required class="form-control" maxlength="<?=(["recipient_name"=>100,"recipient_phone"=>20,"city"=>80][$key]??12)?>" name="<?=$key?>" value="<?=$key==='recipient_name'?h($u['name']):''?>"><?php endif;endforeach;?>
<label class="form-label mt-3">Provinsi / ongkir</label>
<select required class="form-select" id="rate" name="shipping_rate_id"><option value="" data-cost="0">Pilih wilayah</option>
<?php foreach($rates as $rate):?><option value="<?=$rate['id']?>" data-cost="<?=h($rate['shipping_cost'])?>"><?=h($rate['province'])?> — <?=money($rate['shipping_cost'])?></option><?php endforeach;?></select>
<p class="small text-muted mt-2">Total dihitung kembali di server sesuai wilayah yang dipilih.</p>
<button class="btn btn-dark btn-lg mt-3" <?=!$rates||!midtransReady()?'disabled':''?>>Buat pesanan</button></form></div>
<div class="col-lg-5"><div class="p-4 bg-white border"><h3>Ringkasan</h3>
<?php foreach($rows as $r):?><div class="d-flex justify-content-between py-2 border-bottom"><span><?=h($r['name'])?> × <?=$r['quantity']?></span><span><?=money($r['price']*$r['quantity'])?></span></div><?php endforeach;?>
<p class="mt-3">Subtotal <?=money($subtotal)?></p><p>Ongkir <span id="shipping">Pilih wilayah</span></p><h4>Total <span id="total"><?=money($subtotal)?></span></h4>
</div></div></div></main>
<script>const rate=document.getElementById('rate'),shipping=document.getElementById('shipping'),total=document.getElementById('total'),subtotal=<?=json_encode((float)$subtotal)?>;rate.addEventListener('change',()=>{const cost=Number(rate.selectedOptions[0].dataset.cost||0),format=n=>'Rp '+new Intl.NumberFormat('id-ID').format(n);shipping.textContent=rate.value?format(cost):'Pilih wilayah';total.textContent=format(subtotal+cost)});</script>
<?php require __DIR__.'/includes/footer.php';?>
