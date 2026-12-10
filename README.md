# Clothify Thrift

Website penjualan pakaian thrift berbasis PHP Native 8.1, MySQL 8, PDO, Bootstrap 5, dan Midtrans Snap Sandbox. Folder ini adalah satu aplikasi lengkap; tidak memerlukan Laravel atau Composer.

## Kondisi instalasi ini

- Database `clothify_db` sudah dibuat pada MySQL Laragon lokal (`root`, port 3306, password kosong sesuai koneksi yang berhasil diuji).
- Skema berisi 10 tabel dan 10 foreign key. Seed berisi 7 kategori, 15 produk, dan 7 tarif ongkir.
- Server pengembangan dapat dijalankan dengan PHP bawaan Laragon. Bootstrap memakai CDN, sehingga tampilan Bootstrap memerlukan internet.
- Pembayaran nyata Sandbox memerlukan Server Key dan Client Key milik akun Midtrans Anda. Jangan menaruh Server Key di Git.

## Menjalankan

1. Jalankan Laragon dan MySQL 8.
2. Buka PowerShell di folder proyek ini.
3. Untuk instalasi ulang pada MySQL lain, impor `database/clothify_db.sql` lewat tab **Import** phpMyAdmin. File ini memakai `CREATE DATABASE IF NOT EXISTS`; tidak menghapus database lain. Setelah itu jalankan `php database/seed.php` sekali. Pada komputer ini langkah tersebut sudah dilakukan.
4. Salin `config/local.example.php` menjadi `config/local.php` dan sesuaikan kredensial bila berbeda. `local.php` diabaikan oleh Git.
5. Jalankan `D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe -S 127.0.0.1:8000 -t .` dari folder proyek. Buka <http://127.0.0.1:8000>.

Jika perintah `php` sudah tersedia di PATH, cukup `php -S 127.0.0.1:8000 -t .`. Jangan memakai `phpMyAdmin` sebagai server website; itu hanya untuk memeriksa database.

## Akun admin

Admin awal: `admin@clothify.local`. Password dibuat acak saat instalasi dan disampaikan terpisah, tidak disimpan dalam kode. Ganti password dengan menjalankan `php database/create-admin.php admin@clothify.local`, lalu masukkan nama, nomor HP, dan password baru minimal 8 karakter. Skrip ini hanya bisa berjalan dari terminal (CLI), bukan browser. Password database disimpan sebagai hash.

Customer mendaftar melalui `/register.php`. Admin masuk melalui `/login.php`, lalu membuka `/admin/`.

## Mengelola toko

- **Produk:** Admin → Produk → Tambah/Edit. Isi kategori, harga, kondisi, deskripsi, catatan, dan foto. Setelah menyimpan produk, tambahkan ukuran, warna, dan stok pada halaman edit. Foto dibatasi JPG/PNG/WebP maksimal 2 MB. Produk dapat dinonaktifkan tanpa menghapus riwayat transaksi.
- **Kategori:** Admin → Kategori. Tambah atau ubah nama. Kategori yang dipakai produk sengaja tidak dihapus.
- **Ongkir:** Admin → Ongkir. Tambah, ubah, atau nonaktifkan provinsi. Total checkout dihitung ulang oleh server dari tarif aktif di database.
- **Pengiriman:** Admin → Pesanan → Detail. Pesanan yang dibayar akan berstatus `processing`. Isi ekspedisi dan resi lalu klik **Kirim**. Customer melihat resinya dan dapat menekan **Pesanan Diterima**. Admin juga dapat menyelesaikan pesanan `shipped` setelah verifikasi pengiriman.

## Keranjang, checkout, dan stok

Menambah keranjang tidak mengurangi stok. Checkout mengunci baris varian dengan `SELECT ... FOR UPDATE` dalam transaksi MySQL, memeriksa stok terbaru, membuat pesanan dan salinan data produk di `order_items`, lalu mengurangi stok. Dua checkout untuk stok terakhir tidak dapat sama-sama berhasil. Reservasi berlaku 15 menit. Checkout yang gagal di tengah transaksi di-rollback.

Saat notifikasi pembayaran berhasil diverifikasi, pesanan menjadi `processing` dan stok tetap berkurang. Pembayaran yang gagal dapat dicoba ulang pada pesanan yang sama selama reservasi masih berlaku. Saat reservasi habis, tugas terjadwal memeriksa status Midtrans, mencoba mengakhiri transaksi yang masih pending, dan mengembalikan stok hanya sekali. Jika Midtrans tidak dapat dihubungi, tugas ini tidak melepas stok sampai statusnya aman untuk dipastikan. Customer dapat menekan **Coba bayar lagi** pada pesanan yang dibatalkan karena kedaluwarsa; server memeriksa stok terbaru, membuat reservasi baru pada **nomor pesanan yang sama**, dan membuat transaksi Midtrans baru. Jika stok sudah dibeli orang lain, percobaan ulang ditolak. Pembayaran terlambat setelah pembatalan memerlukan pemeriksaan manual.

Windows Task Scheduler pada komputer ini sudah memiliki tugas **ClothifyExpiry** yang berjalan tiap menit tanpa membuka jendela terminal. Tugas ini mengecek apakah server lokal `127.0.0.1:8000` aktif; jika tidak, tugas langsung selesai tanpa memproses pesanan. Jika aktif, tugas menjalankan `database/expire-reservations.php`. Skrip expiry utama tetap dapat dijalankan manual untuk uji. Jika proyek dipindah ke komputer lain, buat tugas tiap menit dengan program `D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php-win.exe` dan argumen `"D:\Documents\PERKULIAHAN\belajar program\Sistem basis data\database\expire-if-server-running.php"`. Tanpa tugas terjadwal, reservasi kedaluwarsa tidak akan dilepas otomatis.

## Midtrans Sandbox

1. Di dashboard Midtrans Sandbox, salin **Server Key** dan **Client Key** ke `config/local.php`; biarkan `MIDTRANS_IS_PRODUCTION = false`.
2. Buka situs melalui URL publik HTTPS untuk webhook, misalnya tunnel sementara yang diarahkan ke `127.0.0.1:8000`. Atur **Payment Notification URL** di dashboard Midtrans menjadi `https://ALAMAT-PUBLIK/callbacks/midtrans-notification.php`. URL `localhost` tidak dapat dijangkau Midtrans.
3. Daftar sebagai customer, tambahkan produk, checkout, lalu tekan **Bayar dengan Midtrans**. Gunakan metode simulasi Sandbox sesuai dashboard Midtrans. Kembali ke riwayat pesanan dan tunggu webhook.
4. Callback memeriksa signature SHA-512 dan mengambil status transaksi dari API Midtrans memakai Server Key. Redirect dari browser tidak pernah menandai pembayaran berhasil. Callback berulang aman karena perubahan status dan stok dijaga oleh transaksi/status pesanan.
5. Untuk menguji expiry, biarkan transaksi lewat 15 menit lalu jalankan tugas expiry. Untuk percobaan baru setelah gagal, buka lagi halaman pembayaran pesanan yang sama sebelum reservasi habis.

Jika kunci belum ada, tombol checkout dinonaktifkan agar pesanan tidak terbuat tanpa jalur pembayaran. Jangan membuat pembayaran palsu langsung di database.

## Relasi database

`categories → products → product_variants`; `users → carts → cart_items`; `users → orders → order_items`; `shipping_rates → orders`; `orders → payments`. `cart_items` dan `order_items` menunjuk `product_variants`. Nama, ukuran, warna, dan harga disalin ke `order_items` saat checkout agar riwayat tetap benar setelah produk diedit.

## Struktur folder

- Halaman customer: `index.php`, `catalog.php`, `product.php`, `cart.php`, `checkout.php`, `payment.php`, `orders.php`, `order-detail.php`, `login.php`, `register.php`.
- `admin/`: dashboard, produk, kategori, ongkir, pesanan.
- `actions/`: perubahan keranjang, checkout, konfirmasi terima.
- `callbacks/`: notifikasi Midtrans.
- `includes/`: fungsi umum, layout, logika pesanan dan stok.
- `config/`: PDO dan Midtrans, plus konfigurasi lokal yang tidak masuk Git.
- `database/`: skema SQL, seed, pembuatan admin CLI, tugas expiry CLI.
- `assets/`, `uploads/products/`: CSS dan foto.
- `tests/`: uji integrasi lokal.

## Pengujian

Perintah: `php tests/integration.php` dan `php tests/concurrency.php`. Skrip pertama membuat data `TEST-` sementara, memeriksa SELECT/INSERT/UPDATE/DELETE, checkout stok 1, penolakan pembeli berikutnya, dan pengembalian stok idempoten. Skrip kedua menjalankan dua proses PHP serentak untuk berebut stok terakhir; tepat satu berhasil. Keduanya membersihkan data uji. Periksa juga `php -l` untuk semua file PHP dan buka homepage, katalog, detail produk di browser.

Pengujian Midtrans Sandbox masih memerlukan kunci API dan URL publik. Uji pengguna melalui browser: registrasi, login, logout, CRUD admin, keranjang, checkout, pembayaran, expiry, pengiriman, dan konfirmasi terima.
