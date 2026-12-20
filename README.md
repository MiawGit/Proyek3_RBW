# Rumah Batik Wijaya

Aplikasi web katalog produk **Rumah Batik Wijaya** — busana batik nusantara dengan sentuhan kontemporer.

Mini Project Proyek 3 — D3 Teknik Informatika.

## Status

Repositori ini berisi **fondasi** aplikasi yang siap dikembangkan fitur-fiturnya secara paralel pada branch masing-masing anggota:

- `main` — fondasi bersama (default branch)
- `noel` — branch kerja anggota
- `Rafli` — branch kerja anggota
- `Fauzan` — branch kerja anggota

## Fitur Fondasi

- Migration & model untuk seluruh data master: seri, jenis, motif, bahan, role, status pesanan, status kesiapan, tier diskon, dan produk.
- Seeder data master **72 produk** (hasil scraping situs asli) + akun demo 2 role.
- Autentikasi login/register dengan middleware role (`user`, `admin`).
- Halaman beranda (seri, kategori, produk terbaru).
- Katalog produk dengan filter seri/kategori/motif/pencarian + pagination.
- Halaman detail produk (harga, ukuran, bahan, ukuran badan).
- Dashboard admin terpisah: ringkasan statistik, kelola produk (tambah/ubah/hapus + stok), kelola role pengguna, dan laporan penjualan.

## Kebutuhan Environment

- PHP 8.4.1+ (dependensi di `composer.lock` tidak bisa dipasang di PHP 8.3)
- Composer
- MySQL/MariaDB (XAMPP) atau SQLite (default)

## Instalasi

```bash
git clone <URL_REPOSITORY>
cd <nama-folder>
composer install
cp .env.example .env
php artisan key:generate
```

Database default adalah **SQLite** (file `database/database.sqlite` dibuat otomatis). Untuk MySQL, ubah bagian `DB_*` pada `.env`.

## Migration & Seeding

```bash
php artisan migrate:fresh --seed
```

Data master yang dimuat: 6 seri, 12 kategori, 8 motif, 8 bahan, 2 role, 7 status pesanan, 4 status kesiapan, 3 tier diskon, **72 produk**, serta **40 contoh pesanan** (untuk laporan penjualan).

## Menjalankan Aplikasi

```bash
php artisan serve
```

Buka http://127.0.0.1:8000

## Fitur Katalog

- Mengikuti prototipe Kelompok 5. Paket Sale tampil **di atas** beranda dan katalog.
- Paket Sale = `jenis_stok` "Stok Lama" dan bukan produk `populer` (BR-04).
- Potongan bertingkat (`ref_tier_diskon`) hanya untuk item Paket Sale (BR-05, BR-06).
- BR-01 (hanya Siap Dijual dan ada stok): set `KATALOG_HANYA_SIAP_JUAL=true` di `.env` setelah data toko terisi.
- Simulasi paket hanya estimasi (1 pcs per produk). Modul transaksi harus menghitung ulang di server.
- Data contoh seperti prototipe (bukan data asli): `php artisan db:seed --class=ContohPaketSeeder`
- Unduh foto produk dari website mitra: `php artisan produk:unduh-gambar`
- Nomor WhatsApp dan alamat website mitra: `config/mitra.php`

## Menghubungkan dengan Website Mitra

Di WordPress mitra: **Appearance > Menus > Custom Links**, taruh di bawah menu *Catalog*.
Isi URL dengan alamat hosting aplikasi ini + `/produk` (bukan `127.0.0.1`).
Tautan per seri juga bisa, mis. `/produk?seri=lawasan-blue`, atau `/paket-sale`.

## Akun Demo

Password semua akun: `password`

| Role  | Email            |
| ----- | ---------------- |
| User  | user@rbw.test    |
| Admin | admin@rbw.test   |

## Struktur Data Master

Data produk dinormalisasi ke tabel referensi (`ref_*`) dengan relasi ke tabel `produk`. Sumber data mentah tersedia pada folder `database/seeders/data/produk.json`.

## Catatan

- Seluruh data produk adalah hasil scraping dari rumahbatikwijaya.co.id untuk keperluan akademik (tidak untuk produksi/komersial).
- Gambar produk tidak disertakan; kartu produk memakai placeholder hingga fitur gambar ditambahkan.
