# Hasil pengujian lokal — 2 Desember 2026

| Fitur | Hasil | Bukti / batas pengujian |
|---|---|---|
| MySQL dan skema | Lulus | MySQL 8.0.30, `SHOW TABLES`: 10 tabel; 10 foreign key; seed: 7 kategori, 15 produk/varian, 7 tarif, 1 admin. |
| Koneksi PDO dan halaman | Lulus | Homepage, katalog, detail produk HTTP 200 dan menampilkan produk database. |
| Registrasi, login, logout | Lulus | Uji HTTP dengan akun sementara; data dibersihkan. Password memakai hash. |
| Keranjang | Lulus | Uji HTTP menambah dan menghapus produk; keranjang berisi produk yang benar. |
| Admin kategori, produk, ongkir | Lulus sebagian | Uji HTTP login admin, menambah kategori, produk, tarif; data uji dibersihkan. Edit, nonaktifkan, dan upload foto belum diuji lewat browser. |
| SQL SELECT/INSERT/UPDATE/DELETE | Lulus | `tests/integration.php`. |
| Checkout, ongkir, reservasi | Lulus pada backend | `tests/integration.php` memeriksa checkout, stok berkurang, pembeli kedua ditolak, stok dikembalikan sekali, serta reservasi ulang pada pesanan sama. Perhitungan total mengambil tarif dari database. Checkout web lengkap menunggu kunci Midtrans. |
| Dua customer bersamaan | Lulus | `tests/concurrency.php`: dua proses PHP berjalan bersamaan, satu berhasil dan satu ditolak; stok akhir 0. |
| Tugas expiry | Lulus untuk pesanan tanpa pembayaran; Sandbox belum diuji | `ClothifyExpiry` terdaftar di Windows Task Scheduler tiap menit dan dijalankan manual oleh scheduler dengan hasil `0`. `tests/integration.php` menjalankan tugas pada reservasi kedaluwarsa dan memverifikasi stok kembali. Pengembalian stok idempoten juga diuji. |
| Midtrans Snap dan webhook | Perlu konfigurasi | Kunci Sandbox dan URL publik webhook belum tersedia. Tidak ada klaim pembayaran berhasil. |
| Pengiriman, resi, konfirmasi terima | Belum diuji end-to-end | Membutuhkan pesanan yang benar-benar dibayar dan diverifikasi Midtrans. Kode membatasi perubahan status dan kepemilikan pesanan. |
| Sintaks PHP | Lulus | `php -l` seluruh file PHP tanpa kesalahan. |

Untuk melanjutkan pengujian pembayaran, isi `config/local.php`, sediakan URL HTTPS publik untuk callback, dan ikuti langkah Midtrans di `README.md`.
