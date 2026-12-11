<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
/**
 * Memeriksa apakah kunci konfigurasi Midtrans (Server Key & Client Key) sudah diisi.
 */
function midtransReady(): bool { return defined('MIDTRANS_SERVER_KEY') && MIDTRANS_SERVER_KEY !== '' && defined('MIDTRANS_CLIENT_KEY') && MIDTRANS_CLIENT_KEY !== ''; }
/**
 * Mengirim permintaan HTTP ke API Midtrans (Snap atau Core API) dan mengembalikan respons JSON.
 */
function midtransRequest(string $method, string $path, ?array $body = null): array {
    if (!midtransReady()) throw new RuntimeException('Kunci Midtrans Sandbox belum diatur di config/local.php.');
    $production = defined('MIDTRANS_IS_PRODUCTION') && MIDTRANS_IS_PRODUCTION;
    $base = str_starts_with($path, '/snap/') ? ($production ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com') : ($production ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com');
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
        CURLOPT_USERPWD => MIDTRANS_SERVER_KEY . ':', CURLOPT_TIMEOUT => 20]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
    $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false) throw new RuntimeException('Koneksi Midtrans gagal: ' . curl_error($ch));
    curl_close($ch);
    $data = json_decode($raw, true);
    if ($code < 200 || $code >= 300 || !is_array($data)) throw new RuntimeException('Midtrans HTTP ' . $code . ': ' . substr($raw, 0, 200));
    return $data;
}
/**
 * Mengambil status transaksi terbaru dari Midtrans berdasarkan order ID.
 */
function midtransStatus(string $id): array { return midtransRequest('GET', '/v2/' . rawurlencode($id) . '/status'); }
/**
 * Mengambil secret key untuk verifikasi signature notifikasi Midtrans.
 */
function midtransSignatureSecret(): string {
    if (defined('MIDTRANS_SIGNATURE_SECRET_KEY') && MIDTRANS_SIGNATURE_SECRET_KEY !== '') {
        return MIDTRANS_SIGNATURE_SECRET_KEY;
    }
    return defined('MIDTRANS_SERVER_KEY') ? MIDTRANS_SERVER_KEY : '';
}
