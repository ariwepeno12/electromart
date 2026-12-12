# ElectroMart

Marketplace elektronik dengan Laravel 12 untuk produk baru dan preloved, akun pembeli/penjual/admin, manajemen pesanan, pembayaran Midtrans/COD, dan asisten belanja Gemini.

## Prasyarat

- PHP 8.2 atau lebih baru dengan ekstensi PDO SQLite atau PDO MySQL
- Composer
- Node.js dan npm

## Menjalankan secara lokal

```powershell
cd C:\laragon\www\electromart
Copy-Item .env.example .env
php artisan key:generate
npm install
if (-not (Test-Path database\database.sqlite)) { New-Item database\database.sqlite -ItemType File | Out-Null }
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Laragon juga dapat menggunakan folder `public` sebagai web root.

Seeder membuat katalog contoh, penjual `toko@electromart.test`, dan pembeli `pembeli@electromart.test`. Atur `DEMO_PASSWORD` di `.env` sebelum `php artisan db:seed` agar dapat masuk ke akun demo. Kredensial demo ini hanya untuk pengembangan lokal, jangan gunakan di produksi. Admin hanya dibuat jika `ADMIN_EMAIL` dan `ADMIN_PASSWORD` diisi sebelum seeding.

## Konfigurasi layanan

### Pembayaran

Mode default adalah simulasi lokal; tombol pembayaran sandbox tidak menagihkan uang sungguhan. Untuk Midtrans, isi:

```dotenv
PAYMENT_GATEWAY_DRIVER=midtrans
MIDTRANS_MERCHANT_ID=...
MIDTRANS_CLIENT_KEY=...
MIDTRANS_SERVER_KEY=...
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_ENABLED_PAYMENTS=bank_transfer,qris,gopay,shopeepay,credit_card
```

Metode online yang diaktifkan di `MIDTRANS_ENABLED_PAYMENTS` akan tampil sebagai pilihan di checkout dan dikirim sebagai metode terpilih ke Midtrans Snap. Metode hanya tersedia jika juga diaktifkan untuk akun/merchant Midtrans. COD dicatat terpisah dari Midtrans; admin harus menyetujui pesanan COD, lalu mengonfirmasi pembayaran setelah menerima bukti/setoran kurir. Jangan setujui pembayaran COD hanya berdasarkan status pesanan dikirim. Atur URL notifikasi Midtrans ke `https://alamat-publik-anda/payments/midtrans/webhook`. `MIDTRANS_SERVER_KEY` hanya digunakan server dan tidak pernah dikirim ke browser. Setiap notifikasi diverifikasi memakai signature dan nilai transaksi sebelum status pembayaran berubah. Untuk transaksi produksi, sediakan URL HTTPS publik yang bisa diakses Midtrans dan lakukan verifikasi akun merchant.

Untuk pembayaran online, penjual dapat mengirim pesanan setelah admin memverifikasi pembayaran. COD baru dianggap lunas setelah admin mengonfirmasi pembayaran diterima. Setelah pembeli menyelesaikan pesanan, bagian penjual dicatat sebagai saldo internal marketplace; transfer bank ke penjual masih memerlukan proses payout terpisah.

### Gemini AI

Buat API key Google Gemini, lalu isi:

```dotenv
GEMINI_API_KEY=...
GEMINI_MODEL=gemini-3.5-flash
```

Chatbot hanya mengirim pesan dari sesi aktif dan konteks katalog yang tersedia. Kunci API berada di server; tanpa kunci yang dikonfigurasi, endpoint menampilkan status layanan belum tersedia. Model dapat diganti melalui `GEMINI_MODEL`; jika API mengembalikan 429/503 atau koneksi timeout, chatbot menampilkan pesan agar pengguna mencoba lagi.

## Basis data

Konfigurasi bawaan memakai SQLite untuk memudahkan pengembangan. Untuk MySQL, sesuaikan `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`, lalu jalankan:

```powershell
php artisan migrate --seed
```

Tabel marketplace dibuat melalui migration Laravel, termasuk pengguna, kategori, produk, keranjang, pesanan, item pesanan, pembayaran, dan riwayat percakapan chatbot.

## Peran

- **Pembeli:** telusuri produk, kelola keranjang, checkout, bayar, dan konfirmasi barang diterima.
- **Penjual:** kelola listing barang baru/bekas, stok, dan resi pengiriman.
- **Admin:** verifikasi pembayaran, mengizinkan pesanan diproses, mengelola kategori, dan meninjau pengguna.
