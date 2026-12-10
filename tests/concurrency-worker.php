<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/../includes/orders.php';
[$script,$userId,$rateId,$barrier]=$argv;
$start=microtime(true);
while(file_get_contents($barrier)!=='go') { if(microtime(true)-$start>10)exit(2); usleep(10000); }
try{createOrder((int)$userId,['shipping_rate_id'=>(int)$rateId,'recipient_name'=>'Test','recipient_phone'=>'08123456789','shipping_address'=>'Jl. Test','city'=>'Test','postal_code'=>'12345']);echo 'ok';}
catch(RuntimeException $e){if(str_contains($e->getMessage(),'Stok'))echo 'sold';else{fwrite(STDERR,$e->getMessage());exit(3);}}
