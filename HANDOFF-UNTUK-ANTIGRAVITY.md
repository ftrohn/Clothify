# Serah Terima Proyek Clothify untuk Antigravity

Dokumen ini memberi konteks proyek kepada AI yang akan melanjutkan pekerjaan. Baca dokumen ini dan `README.md`, `TESTING.md`, serta kode aktual sebelum mengubah apa pun. Folder proyek saat ini bernama `clothify`.

## Tujuan dan batasan teknis

Clothify adalah website toko pakaian thrift/preloved untuk tugas akhir Sistem Basis Data mahasiswa semester 3. Aplikasi harus mudah dipelajari dan dijelaskan. Gunakan PHP Native 8.x, MySQL 8, PDO, HTML/CSS, Bootstrap 5, dan JavaScript dasar. Hindari rewrite besar dan framework besar.

Bahasa antarmuka utama Bahasa Indonesia. Gaya visual toko adalah editorial streetwear dengan warna krem dan sage, tipografi tegas, foto besar, dan layout responsif.

## Aturan penting

- Baca kode aktual dan pertahankan satu aplikasi yang sudah ada.
- Jangan menimpa database, `config/local.php`, foto upload, atau data pengguna.
- Jangan tampilkan atau salin API key ke dokumentasi, chat, log, atau commit. `config/local.php` rahasia dan diabaikan Git.
- Server Key Midtrans pernah dikirim lewat chat. Anggap kunci itu terekspos. Pemilik perlu mencabutnya di dashboard dan membuat kunci baru.
- Folder aktif saat dokumen ini dibuat `D:\Documents\PERKULIAHAN\belajar program\clothify`. Jangan memakai path lama `Sistem basis data`.
- Database bernama `clothify_db`. Jangan menghapus atau membuat ulang database secara destruktif.
- Role admin hanya untuk pengelolaan toko. Pembelian hanya untuk role customer. Pembatasan harus diperiksa server, bukan hanya disembunyikan di tampilan.
- Jangan menandai pembayaran sukses berdasarkan redirect browser. Verifikasi status dengan Midtrans.
- Instruksi untuk pemilik harus singkat dan mudah diikuti pemula.

## Teknologi dan cara menjalankan

PHP Laragon berada di `D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe`. MySQL Laragon sebelumnya terdeteksi versi 8.0.30 di port 3306 dengan engine InnoDB. Jalankan `run.bat` dari folder proyek, aktifkan MySQL Laragon, lalu buka `http://127.0.0.1:8000`. Bootstrap dan Google Fonts memakai CDN, sehingga perlu internet.

`config/database.php` mengatur PDO dan zona waktu Asia/Jakarta. `config/local.php` memuat rahasia runtime. `config/local.example.php` adalah template kosong.

## Peta kode

- Halaman toko: `index.php`, `catalog.php`, `product.php`, `cart.php`, `checkout.php`, `payment.php`, `orders.php`, `order-detail.php`, `login.php`, `register.php`, `logout.php`.
- `admin/`: dashboard, produk dan varian, kategori, ongkir, pesanan, detail pesanan.
- `actions/`: aksi keranjang, checkout, pemeriksaan pembayaran, retry payment, konfirmasi penerimaan.
- `callbacks/midtrans-notification.php`: webhook Midtrans.
- `includes/functions.php`: sesi, CSRF, escape HTML, guard role, helper cart.
- `includes/orders.php`: checkout transaksional, stok, order, Snap token, sinkronisasi pembayaran.
- `includes/header.php` dan `includes/footer.php`: layout bersama.
- `assets/css/style.css`: tema editorial. `assets/images/store-editorial.jpg`: foto hero. `placeholder.svg`: gambar produk contoh.
- `database/clothify_db.sql`: definisi 10 tabel.
- `database/seed.php`: 7 kategori, 15 produk contoh, dan 7 tarif ongkir.
- `database/create-admin.php`: buat/reset admin via CLI, password disimpan sebagai hash.
- `database/expire-reservations.php`: periksa pembayaran kedaluwarsa dan lepaskan stok setelah status aman.
- `database/expire-if-server-running.php`: wrapper scheduler yang hanya menjalankan expiry jika server lokal aktif.
- `database/sync-payments.php`: sinkronisasi transaksi pending lewat API Midtrans.
- `tests/integration.php` dan `tests/concurrency.php`: pengujian backend order dan stok.

## Database dan aturan bisnis

Sepuluh tabel inti adalah `users`, `categories`, `products`, `product_variants`, `carts`, `cart_items`, `shipping_rates`, `orders`, `order_items`, dan `payments`. Relasi kategori ke produk ke varian, pengguna ke keranjang dan order, keranjang ke item, order ke item dan payment, tarif ke order, serta varian ke item keranjang dan item order. `order_items` menyimpan snapshot nama, ukuran, warna, harga saat transaksi.

Menambah ke keranjang tidak memotong stok. Checkout memakai transaksi database, `SELECT ... FOR UPDATE`, memeriksa stok terbaru, lalu mengurangi stok untuk reservasi 15 menit. Dua customer yang berebut stok terakhir tidak boleh keduanya berhasil. Pembayaran sukses yang diverifikasi membuat order `processing` dan stok tetap berkurang. Pembayaran gagal atau kedaluwarsa mengembalikan stok maksimal satu kali. Jika status Midtrans tidak jelas, jangan kembalikan stok.

Retry pembayaran memakai nomor order sama, membuat transaksi Midtrans baru, dan mengecek ulang stok. Ongkir diambil dari tarif aktif di database, total dihitung di server. Admin mengisi ekspedisi/resi setelah pembayaran. Customer hanya dapat mengonfirmasi order miliknya yang berstatus `shipped`.

## Midtrans

`MIDTRANS_SERVER_KEY` dipakai request backend, `MIDTRANS_CLIENT_KEY` dipakai Snap.js, dan `MIDTRANS_SIGNATURE_SECRET_KEY` dipakai validasi signature bila akun memisahkan kunci tersebut. Simpan semua nilai hanya di `config/local.php`. Mode pengembangan `MIDTRANS_IS_PRODUCTION=false`.

Webhook `callbacks/midtrans-notification.php` memverifikasi signature lalu mengambil status langsung dari API. Midtrans tidak dapat mengirim webhook ke localhost. Pengujian webhook memerlukan URL HTTPS publik yang diarahkan ke port 8000 dan disimpan sebagai Payment Notification URL di dashboard. Halaman order menyediakan tombol **Periksa pembayaran** yang memeriksa status melalui server. Task Windows `ClothifyExpiry` pernah dijadwalkan tiap menit ke folder `clothify`. Periksa path task jika folder dipindah.

Pernah ada pesanan yang disinkronkan manual dan Midtrans mengembalikan sukses. Statusnya menjadi `paid` dan `processing`. Database live dapat berubah, jadi periksa status terbaru dan jangan menganggap informasi historis masih berlaku.

## Keamanan dan role

Password memakai `password_hash` dan `password_verify`. Form perubahan data memakai CSRF, query memakai PDO prepared statements, output di-escape lewat `h()`, upload gambar membatasi JPG/PNG/WebP maksimal 2 MB. `requireCustomer()` melindungi belanja, `requireAdmin()` melindungi dashboard. Customer hanya boleh melihat dan mengubah order miliknya.

Jangan salin password admin lama atau kunci yang pernah dibagikan ke dokumen. Password admin bisa direset melalui skrip CLI.

## Pengujian tersedia

`TESTING.md` berisi hasil historis yang mungkin belum mencakup perubahan terakhir.

- `php tests/integration.php` memeriksa SQL, reservasi, pengembalian stok idempoten, retry order, dan expiry tanpa pembayaran.
- `php tests/concurrency.php` menjalankan dua proses berebut stok terakhir.
- `php -l nama-file.php` memeriksa sintaks PHP.
- Pengujian Midtrans end-to-end memerlukan kunci Sandbox valid dan URL webhook HTTPS. Jangan klaim lulus tanpa benar-benar menjalankannya.
- Setelah perubahan, jalankan pemeriksaan relevan dan laporkan yang betul-betul dilakukan.

## Langkah awal untuk AI penerus

1. Baca file yang terkait dan kondisi proyek aktual sebelum mengedit.
2. Periksa server, MySQL, scheduler, konfigurasi tanpa mencetak nilai rahasia.
3. Ikuti permintaan pengguna dan buat perubahan sesederhana mungkin.
4. Jaga alur checkout, pembayaran, stok, role, dan kepemilikan order.
5. Perbarui README jika cara run atau konfigurasi berubah.
