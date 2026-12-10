<?php
// Jalankan sekali dari terminal: php database/seed.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/database.php';
$db=db();
$categories=['Kaos','Kemeja','Jaket','Hoodie','Celana','Tas','Aksesori'];
$q=$db->prepare('INSERT INTO categories(name,slug) VALUES(?,?) ON DUPLICATE KEY UPDATE name=VALUES(name)');
foreach($categories as $name) $q->execute([$name,strtolower($name)]);
$products=[
 ['Jaket','Vintage Denim Jacket','Levi Style',275000,'Good','Jejak pakai ringan','M','Biru',1],
 ['Kaos','Oversized Graphic Tee','Unbranded',95000,'Like New','Tidak ada','XL','Hitam',2],
 ['Celana','Cargo Pants Vintage','Urban Field',185000,'Good','Warna sedikit pudar','L','Olive',1],
 ['Kemeja','Flannel Shirt','Heritage',135000,'Good','Tidak ada','M','Merah',1],
 ['Hoodie','Retro Hoodie','Northside',220000,'Like New','Tidak ada','L','Abu-abu',1],
 ['Tas','Vintage Shoulder Bag','Classic',165000,'Fair','Goresan kecil di gesper','One Size','Cokelat',1],
 ['Jaket','Windbreaker 90s','Sportline',210000,'Good','Tidak ada','L','Hijau',0],
 ['Kaos','Band Tee Washed','Tour Archive',120000,'Fair','Print memudar','M','Hitam',1],
 ['Celana','Straight Denim Jeans','Denim Co',175000,'Good','Tidak ada','32','Biru',2],
 ['Kemeja','Oxford Stripe Shirt','Daily Studio',140000,'Like New','Tidak ada','L','Putih',1],
 ['Hoodie','Zip Hoodie Vintage','Campus',195000,'Good','Ujung lengan sedikit pudar','M','Navy',1],
 ['Tas','Canvas Tote Vintage','Market Goods',85000,'Good','Tidak ada','One Size','Krem',3],
 ['Aksesori','Leather Belt Classic','Crafted',70000,'Fair','Patina alami','One Size','Cokelat',1],
 ['Aksesori','Vintage Cap','Athletic',65000,'Good','Tidak ada','One Size','Hitam',0],
 ['Jaket','Corduroy Trucker','Old Town',245000,'Like New','Tidak ada','XL','Cokelat',1],
];
$cat=$db->query('SELECT name,id FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
$p=$db->prepare('INSERT INTO products(category_id,name,slug,brand,description,condition_grade,condition_notes,price,image) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
$v=$db->prepare('INSERT INTO product_variants(product_id,size,color,stock) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE id=id');
foreach($products as [$category,$name,$brand,$price,$grade,$notes,$size,$color,$stock]) {
 $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-'));
 $p->execute([$cat[$category],$name,$slug,$brand,'Pilihan thrift kurasi Clothify.', $grade,$notes,$price,'assets/images/placeholder.svg']);
 $v->execute([(int)$db->lastInsertId(),$size,$color,$stock]);
}
$s=$db->prepare('INSERT INTO shipping_rates(province,shipping_cost) VALUES(?,?) ON DUPLICATE KEY UPDATE province=VALUES(province)');
foreach(['DKI Jakarta'=>15000,'Jawa Barat'=>18000,'Jawa Tengah'=>22000,'Jawa Timur'=>25000,'Banten'=>17000,'DI Yogyakarta'=>22000,'Bali'=>35000] as $province=>$cost) $s->execute([$province,$cost]);
echo "Seed selesai: 7 kategori, 15 produk, 7 ongkir.\n";
