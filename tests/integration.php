<?php
// Pengujian lokal terisolasi; membuat dan membersihkan data berawalan TEST-.
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require_once __DIR__.'/../includes/orders.php';
$db=db();$ids=[];$orderIds=[];
try{
 $db->prepare('INSERT INTO categories(name,slug) VALUES(?,?)')->execute(['TEST-Category-'.bin2hex(random_bytes(4)),'test-'.bin2hex(random_bytes(4))]);$cat=(int)$db->lastInsertId();
 $db->prepare('UPDATE categories SET name=? WHERE id=?')->execute(['TEST-Updated',$cat]);$q=$db->prepare('SELECT name FROM categories WHERE id=?');$q->execute([$cat]);if($q->fetchColumn()!=='TEST-Updated')throw new RuntimeException('SELECT/UPDATE gagal');
 $db->prepare("INSERT INTO products(category_id,name,slug,brand,description,condition_grade,condition_notes,price,image) VALUES(?,'TEST-Product',?,'Test','','Good','',10000,'assets/images/placeholder.svg')")->execute([$cat,'test-product-'.bin2hex(random_bytes(4))]);$product=(int)$db->lastInsertId();
 $db->prepare("INSERT INTO product_variants(product_id,size,color,stock) VALUES(?,'M','Black',1)")->execute([$product]);$variant=(int)$db->lastInsertId();
 $db->prepare("INSERT INTO shipping_rates(province,shipping_cost) VALUES(?,5000)")->execute(['TEST-Province-'.bin2hex(random_bytes(4))]);$rate=(int)$db->lastInsertId();
 for($n=1;$n<=2;$n++){$db->prepare("INSERT INTO users(name,email,password,phone,role) VALUES(?,?,?,?, 'customer')")->execute(['TEST-'.$n,'test-'.bin2hex(random_bytes(6)).'@example.invalid',password_hash('TestPassword123',PASSWORD_DEFAULT),'08123456789']);$ids[]=(int)$db->lastInsertId();$cart=cartId($ids[$n-1]);$db->prepare('INSERT INTO cart_items(cart_id,product_variant_id,quantity) VALUES(?,?,1)')->execute([$cart,$variant]);}
 $data=['shipping_rate_id'=>$rate,'recipient_name'=>'Test','recipient_phone'=>'08123456789','shipping_address'=>'Jl. Test','city'=>'Test','postal_code'=>'12345'];
 $orderIds[]=createOrder($ids[0],$data);$q=$db->prepare('SELECT stock FROM product_variants WHERE id=?');$q->execute([$variant]);if((int)$q->fetchColumn()!==0)throw new RuntimeException('Reservasi tidak mengurangi stok');
 try{createOrder($ids[1],$data);throw new RuntimeException('Checkout kedua seharusnya ditolak');}catch(RuntimeException $e){if(!str_contains($e->getMessage(),'Stok'))throw $e;}
 $db->beginTransaction();releaseOrderStock($db,$orderIds[0]);releaseOrderStock($db,$orderIds[0]);$db->commit();$q->execute([$variant]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Stok dikembalikan lebih dari sekali');
 renewOrder($orderIds[0],$ids[0]);$q->execute([$variant]);if((int)$q->fetchColumn()!==0)throw new RuntimeException('Reservasi ulang gagal');
 $db->prepare('UPDATE orders SET reservation_expires_at=DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id=?')->execute([$orderIds[0]]);
 require __DIR__.'/../database/expire-reservations.php';
 $stockQuery=$db->prepare('SELECT stock FROM product_variants WHERE id=?');$stockQuery->execute([$variant]);if((int)$stockQuery->fetchColumn()!==1)throw new RuntimeException('Tugas expiry tidak mengembalikan stok');
 echo "PASS: SELECT, INSERT, UPDATE; checkout pertama; stok habis menolak checkout kedua; release idempoten; reservasi ulang; expiry tanpa pembayaran.\n";
}finally{
 if($db->inTransaction())$db->rollBack();
 foreach($orderIds as $id){$db->prepare('DELETE FROM payments WHERE order_id=?')->execute([$id]);$db->prepare('DELETE FROM order_items WHERE order_id=?')->execute([$id]);$db->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);}
 foreach($ids as $id){$q=$db->prepare('SELECT id FROM carts WHERE user_id=?');$q->execute([$id]);$cart=$q->fetchColumn();if($cart){$db->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cart]);$db->prepare('DELETE FROM carts WHERE id=?')->execute([$cart]);}$db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);}
 if(isset($variant))$db->prepare('DELETE FROM product_variants WHERE id=?')->execute([$variant]);
 if(isset($product))$db->prepare('DELETE FROM products WHERE id=?')->execute([$product]);
 if(isset($cat))$db->prepare('DELETE FROM categories WHERE id=?')->execute([$cat]);
 if(isset($rate))$db->prepare('DELETE FROM shipping_rates WHERE id=?')->execute([$rate]);
 echo "PASS: DELETE dan pembersihan data uji.\n";
}
