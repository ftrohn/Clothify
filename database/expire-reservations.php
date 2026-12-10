<?php
// Jadwalkan setiap menit melalui Windows Task Scheduler / cron.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../includes/orders.php';
$orders=db()->query("SELECT id FROM orders WHERE status='pending_payment' AND reservation_expires_at<=NOW() ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach($orders as $orderId){
 try{
  $q=db()->prepare("SELECT * FROM payments WHERE order_id=? AND status='pending'");$q->execute([$orderId]);
  foreach($q->fetchAll() as $p){
   if(!$p['snap_token'])$remote=['order_id'=>$p['midtrans_order_id'],'gross_amount'=>$p['amount'],'transaction_status'=>'expire'];
   else{
    try{$remote=midtransStatus($p['midtrans_order_id']);}
    catch(Throwable $e){if(!str_contains($e->getMessage(),'HTTP 404'))throw $e;$remote=['order_id'=>$p['midtrans_order_id'],'gross_amount'=>$p['amount'],'transaction_status'=>'expire'];}
    if(in_array($remote['transaction_status']??'',['pending','authorize'],true)){
     midtransRequest('POST','/v2/'.rawurlencode($p['midtrans_order_id']).'/expire');$remote=midtransStatus($p['midtrans_order_id']);
    }
   }
   applyPaymentStatus((int)$p['id'],$remote);
  }
  $db=db();$db->beginTransaction();
  $q=$db->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');$q->execute([$orderId]);$status=$q->fetchColumn();
  $q=$db->prepare("SELECT COUNT(*) FROM payments WHERE order_id=? AND status IN ('pending','paid')");$q->execute([$orderId]);
  if($status==='pending_payment' && !(int)$q->fetchColumn())releaseOrderStock($db,(int)$orderId);
  $db->commit();echo "Order $orderId checked\n";
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();fwrite(STDERR,"Order $orderId: ".$e->getMessage()."\n");}
}
