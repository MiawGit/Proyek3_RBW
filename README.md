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

- PHP 8.3+ (dikembangkan dengan PHP 8.5)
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
