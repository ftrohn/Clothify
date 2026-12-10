<?php
// Hanya CLI. Jalankan: php database/create-admin.php email@contoh.com
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../config/database.php';
$email=trim($argv[1] ?? '');
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { fwrite(STDERR,"Masukkan email admin sebagai argumen.\n"); exit(1); }
echo 'Nama admin: '; $name=trim(fgets(STDIN));
echo 'Nomor HP: '; $phone=trim(fgets(STDIN));
echo 'Password baru (min. 8 karakter): '; $password=rtrim((string)fgets(STDIN),"\r\n");
if (!$name || !$phone || strlen($password)<8) { fwrite(STDERR,"Data belum lengkap.\n"); exit(1); }
$q=db()->prepare("INSERT INTO users(name,email,password,phone,role) VALUES(?,?,?,?,'admin') ON DUPLICATE KEY UPDATE name=VALUES(name),password=VALUES(password),phone=VALUES(phone),role='admin'");
$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$phone]);
echo "Admin tersimpan. Jalankan lagi untuk mengganti password.\n";
