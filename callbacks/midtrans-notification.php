<?php
require_once __DIR__.'/../includes/orders.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
try{
 $raw=file_get_contents('php://input');$payload=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 $id=(string)($payload['order_id']??'');$signature=(string)($payload['signature_key']??'');
 if(!$id||!midtransReady()||!hash_equals(hash('sha512',$id.($payload['status_code']??'').($payload['gross_amount']??'').midtransSignatureSecret()),$signature))throw new RuntimeException('Signature tidak valid.');
 $q=db()->prepare('SELECT id FROM payments WHERE midtrans_order_id=?');$q->execute([$id]);$paymentId=(int)$q->fetchColumn();if(!$paymentId)throw new RuntimeException('Transaksi tidak dikenal.');
 $remote=midtransStatus($id);applyPaymentStatus($paymentId,$remote);
 http_response_code(200);echo 'OK';
}catch(Throwable $e){error_log('Midtrans callback: '.$e->getMessage());http_response_code(400);echo 'Notification rejected';}
