# Rumah Batik Wijaya — Katalog & Dashboard Admin

Aplikasi web **Rumah Batik Wijaya** (busana batik nusantara kontemporer dari Bandung) untuk Mini Project Proyek 3, D3 Teknik Informatika.

Branch `Rafli` kini sudah **digabung dengan `main`** (tampilan katalog, paket bundling, keranjang, checkout/pembayaran, pesanan) dan ditambah fitur dashboard admin yang sebelumnya ada di branch `Rafli`.

Aplikasi memiliki **2 role saja**:

| Role | Kode di database | Akses |
| --- | --- | --- |
| Customer (User) | `user` | Katalog, paket, keranjang, checkout, pembayaran, pesanan sendiri |
| Admin | `admin` | Semua akses customer + dashboard admin (produk, stok, kategori, paket, pesanan masuk, akun, laporan) |

Tidak ada role `staff` lagi. Login sudah memeriksa role:
- Admin → diarahkan ke `/admin` (Dashboard Admin)
- Customer → diarahkan ke `/produk` (Katalog)

## Kebutuhan Environment

- PHP 8.4.1+ (dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`)
- Composer
- MySQL/MariaDB (XAMPP) — default `.env` memakai database `proyek3_rbw`
- (Opsional) SQLite untuk unit test — sudah diatur di `phpunit.xml`

## Instalasi

```bash
git clone https://github.com/MiawGit/Proyek3_RBW.git
cd Proyek3_RBW
git checkout Rafli

composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan bagian database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=proyek3_rbw
DB_USERNAME=root
DB_PASSWORD=
```

> **Penting:** jalankan MySQL di XAMPP Control Panel dan buat database `proyek3_rbw` di phpMyAdmin.
> Struktur tabel pesanan mengikuti `main`, sehingga database lama dari branch sebelumnya **harus di-reset**.

## Migration & Seeding

```bash
php artisan migrate:fresh --seed
```

Yang di-seed:
- Data master: 6 seri/koleksi, 12 kategori (jenis), 8 motif, 8 bahan, 2 role, 7 status pesanan, 4 status kesiapan, 3 tier diskon
- **72 produk** dari `database/seeders/data/produk.json` + stok awal
- **3 paket bundling** contoh (`PaketSeeder`)
- **4 akun** (3 customer + 1 admin)
- **60 pesanan contoh** tersebar 45 hari terakhir (`PesananSeeder`) untuk mengisi dashboard dan laporan

Seeding aman dijalankan berulang untuk akun, paket, dan pesanan contoh.

## Menjalankan Aplikasi

```bash
php artisan serve
```

Buka http://127.0.0.1:8000

## Akun Demo

Password semua akun: `password`

| Role | Email |
| --- | --- |
| Admin | `admin@rbw.test` |
| Customer | `user@rbw.test` |
| Customer | `budi@rbw.test` |
| Customer | `sari@rbw.test` |

Registrasi publik (`/register`) selalu membuat akun dengan role **customer/user**. Akun admin hanya bisa dibuat oleh admin lewat menu **Akun Pengguna**.

## Fitur Customer

- Katalog produk dengan filter seri, kategori, motif, rentang harga, pencarian, dan urutan
- Paket bundling hemat tampil di atas katalog + halaman `/paket`
- Detail produk (harga, ukuran, bahan, ukuran badan, foto)
- Keranjang produk satuan & paket, validasi stok gabungan
- Checkout, konfirmasi pembayaran, pembatalan sebelum bayar (stok dikembalikan), pesanan kedaluwarsa
- Halaman **Pesanan Saya** dengan status pesanan
- Konfirmasi terima pesanan setelah dikirim

## Fitur Dashboard Admin (`/admin`)

Tampilan dashboard memakai stylesheet dan header yang sama dengan website utama (`public/css/app.css`), dengan menu navigasi khusus admin.

1. **Ringkasan** — pendapatan pesanan terbayar, jumlah pesanan terbayar, item terjual, pesanan menunggu pembayaran, total produk/customer, stok siap dijual & stok lama, grafik penjualan per kategori, produk terlaris, dan pesanan terbaru.
2. **Produk & Stok**
   - Tambah produk baru (lengkap dengan kategori, koleksi/seri, motif, bahan, harga, stok, status kesiapan, jenis stok, label populer, ukuran badan, foto upload).
   - Saat menambah produk, produk bisa **sekaligus dimasukkan ke paket/katalog paket yang sudah ada** (pilih paket, qty, dan peran: Koleksi Baru / Stok Gudang).
   - Ubah cepat harga, stok, status kesiapan, jenis stok, dan label populer langsung dari tabel.
   - Halaman ubah produk lengkap + hapus produk (produk yang sudah dipakai pesanan tidak bisa dihapus).
   - Foto disimpan di `public/images/produk/{slug}.{ext}`.
3. **Kategori & Koleksi** — tambah/hapus kategori (jenis) dan koleksi (seri) yang dipakai produk.
4. **Paket & Diskon** — buat paket baru, ubah nama/deskripsi/diskon/harga paket/status aktif, hapus paket, tambah & keluarkan produk di dalam paket.
5. **Pesanan Masuk** — daftar pembelian yang masuk: nomor, tanggal pesan, **siapa pembelinya** (nama, email, telepon, kota), item yang dibeli, total, **status pembayaran/metode/tanggal bayar**, nomor resi. Bisa dicari dan difilter per status. Halaman **Detail Pesanan** menampilkan data pembeli, alamat, rincian item, total, status, aksi **Proses** (setelah Lunas) dan **Kirim** (dengan nomor resi).
6. **Akun Pengguna** — daftar akun, buat akun customer/admin, ubah role, hapus akun (tidak bisa menghapus/menurunkan role akun sendiri dan akun yang punya riwayat pesanan).
7. **Laporan Penjualan** — rekap **per produk** dalam rentang tanggal (default bulan berjalan; tersedia pintasan 7 hari, 30 hari, bulan ini) dan filter kategori:
   - produk apa yang terjual,
   - kuantitas terjual (pcs),
   - omzet sebelum diskon,
   - pemasukan setelah diskon,
   - total pesanan terbayar, total item terjual, total pemasukan, total diskon,
   - daftar pesanan terbayar pada periode tersebut,
   - **Ekspor CSV**.

Hanya pesanan berstatus terbayar (Lunas, Diproses, Dikirim, Selesai) yang dihitung dalam laporan dan ringkasan.

## Alur Status Pesanan

`Menunggu Pembayaran` → `Lunas` → `Diproses` → `Dikirim` → `Selesai`

Status lain: `Dibatalkan` dan `Kedaluwarsa` (stok produk dikembalikan).

## Struktur Data Utama

- Master: `ref_seri`, `ref_jenis`, `ref_motif`, `ref_bahan`, `ref_role`, `ref_status_pesanan`, `ref_status_kesiapan`, `ref_tier_diskon`
- Produk: `produk` (relasi ke master, punya `slug`, `stok`, `jenis_stok`, `populer`, `status_kesiapan_id`)
- Paket: `paket`, `paket_item` (paket berisi produk dengan qty & peran `stok_baru`/`stok_lama`)
- Transaksi: `pesanan`, `pesanan_item` (menyimpan `paket_id` & `nama_paket` untuk item dari paket)
- Akun: `users` dengan kolom `role` (`user` atau `admin`, ada CHECK constraint di MySQL)

## Pengujian

```bash
php artisan test
```

Test berjalan di SQLite in-memory dan mencakup: login & redirect per role, proteksi halaman admin, CRUD produk & assign ke paket, kategori, paket, pesanan masuk (proses/kirim), laporan penjualan per produk + ekspor CSV, serta alur keranjang → checkout → bayar → kirim → terima.

## Catatan Perubahan dari Branch Sebelumnya

- Tabel & migration pesanan lama (`2026_12_13_000001_create_pesanan_tables.php`) dihapus dan memakai skema `main` (`nomor_pesanan`, `subtotal`, `nominal_diskon`, `total`, `metode_pembayaran`, `dibayar_at`, `nomor_resi`, dll.).
- Role `staff` dihapus; hanya `user` (customer) dan `admin`.
- Tampilan dashboard admin disatukan dengan gaya website utama (memakai `public/css/app.css`, `public/css/admin.css` lama dihapus).
- Data contoh pesanan di `PesananSeeder` sudah disesuaikan dengan skema baru.
- Data produk berasal dari hasil scraping `rumahbatikwijaya.co.id` untuk keperluan akademik.
