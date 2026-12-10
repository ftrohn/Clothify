<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'clothify_sessions';
    if (!is_dir($sessionDir) && !mkdir($sessionDir, 0700, true) && !is_dir($sessionDir)) throw new RuntimeException('Folder sesi tidak dapat dibuat.');
    session_save_path($sessionDir);
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function go(string $path): never { header('Location: ' . $path); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function checkCsrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Token formulir tidak valid.'); } }
function user(): ?array { return $_SESSION['user'] ?? null; }
function requireLogin(): array { if (!user()) go('/login.php'); return user(); }
function requireCustomer(): array {
    $account = requireLogin();
    if ($account['role'] !== 'customer') {
        http_response_code(403);
        exit('Fitur belanja hanya tersedia untuk akun customer.');
    }
    return $account;
}
function requireAdmin(): array { $u=requireLogin(); if ($u['role'] !== 'admin') { http_response_code(403); exit('Akses ditolak.'); } return $u; }
function flash(string $message, string $type='info'): void { $_SESSION['flash'] = [$message,$type]; }
function slug(string $s): string { $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $s), '-')); return $s ?: 'item'; }
function postString(string $key, int $max=255): string { return mb_substr(trim((string)($_POST[$key] ?? '')),0,$max); }
function cartId(int $userId): int {
    $db=db(); $db->prepare('INSERT INTO carts(user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id=user_id')->execute([$userId]);
    $q=$db->prepare('SELECT id FROM carts WHERE user_id=?'); $q->execute([$userId]); return (int)$q->fetchColumn();
}
function cartRows(int $userId): array {
    $q=db()->prepare('SELECT ci.*,p.name,p.price,p.image,p.is_active,v.size,v.color,v.stock FROM cart_items ci JOIN carts c ON c.id=ci.cart_id JOIN product_variants v ON v.id=ci.product_variant_id JOIN products p ON p.id=v.product_id WHERE c.user_id=? ORDER BY ci.id');
    $q->execute([$userId]); return $q->fetchAll();
}
function orderStatusLabel(string $s): string { return ['pending_payment'=>'Menunggu pembayaran','processing'=>'Diproses','shipped'=>'Dikirim','completed'=>'Selesai','cancelled'=>'Dibatalkan'][$s] ?? $s; }
