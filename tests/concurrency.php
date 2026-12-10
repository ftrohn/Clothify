<?php
// Dua proses PHP berebut stok varian terakhir; data uji dibersihkan.
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/../includes/orders.php';
$db=db();$users=[];$processes=[];$barrier=tempnam(sys_get_temp_dir(),'cf_');
try{
 $suffix=bin2hex(random_bytes(4));
 $db->prepare('INSERT INTO categories(name,slug) VALUES(?,?)')->execute(['TEST-Concurrency-'.$suffix,'test-concurrency-'.$suffix]);$cat=(int)$db->lastInsertId();
 $db->prepare("INSERT INTO products(category_id,name,slug,brand,description,condition_grade,condition_notes,price,image) VALUES(?,'TEST-Concurrency',?,'Test','','Good','',10000,'assets/images/placeholder.svg')")->execute([$cat,'test-concurrency-product-'.$suffix]);$product=(int)$db->lastInsertId();
 $db->prepare("INSERT INTO product_variants(product_id,size,color,stock) VALUES(?,'M','Black',1)")->execute([$product]);$variant=(int)$db->lastInsertId();
 $db->prepare('INSERT INTO shipping_rates(province,shipping_cost) VALUES(?,5000)')->execute(['TEST-Concurrency-'.$suffix]);$rate=(int)$db->lastInsertId();
 for($i=0;$i<2;$i++){$db->prepare("INSERT INTO users(name,email,password,phone,role) VALUES(?,?,?,?, 'customer')")->execute(['TEST-Concurrency','test-concurrency-'.$suffix.'-'.$i.'@example.invalid',password_hash('TestPassword123',PASSWORD_DEFAULT),'08123456789']);$users[]=(int)$db->lastInsertId();$cart=cartId($users[$i]);$db->prepare('INSERT INTO cart_items(cart_id,product_variant_id,quantity) VALUES(?,?,1)')->execute([$cart,$variant]);}
 foreach($users as $id){$pipes=[];$proc=proc_open([PHP_BINARY,__DIR__.'/concurrency-worker.php',(string)$id,(string)$rate,$barrier],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($proc))throw new RuntimeException('Gagal membuka worker.');fclose($pipes[0]);$processes[]=[$proc,$pipes];}
 file_put_contents($barrier,'go');$results=[];
 foreach($processes as [$proc,$pipes]){$results[]=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($proc);if($code!==0)throw new RuntimeException('Worker gagal: '.$error);}
 sort($results);$q=$db->prepare('SELECT stock FROM product_variants WHERE id=?');$q->execute([$variant]);
 if($results!==['ok','sold']||(int)$q->fetchColumn()!==0)throw new RuntimeException('Hasil konkurensi salah: '.json_encode($results));
 echo "PASS: dua proses checkout simultan; satu berhasil, satu ditolak; stok akhir 0.\n";
}finally{
 foreach($users as $id){$q=$db->prepare('SELECT id FROM orders WHERE user_id=?');$q->execute([$id]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $order){$db->prepare('DELETE FROM order_items WHERE order_id=?')->execute([$order]);$db->prepare('DELETE FROM orders WHERE id=?')->execute([$order]);}$q=$db->prepare('SELECT id FROM carts WHERE user_id=?');$q->execute([$id]);$cart=$q->fetchColumn();if($cart){$db->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cart]);$db->prepare('DELETE FROM carts WHERE id=?')->execute([$cart]);}$db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);}
 if(isset($variant))$db->prepare('DELETE FROM product_variants WHERE id=?')->execute([$variant]);
 if(isset($product))$db->prepare('DELETE FROM products WHERE id=?')->execute([$product]);
 if(isset($cat))$db->prepare('DELETE FROM categories WHERE id=?')->execute([$cat]);
 if(isset($rate))$db->prepare('DELETE FROM shipping_rates WHERE id=?')->execute([$rate]);
 if(is_file($barrier))unlink($barrier);
}
