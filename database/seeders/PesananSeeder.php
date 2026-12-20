<?php

namespace Database\Seeders;

use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\StatusPesanan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Pesanan contoh untuk mengisi dashboard admin, daftar pembelian, dan laporan
 * penjualan (periode 45 hari terakhir). Aman dijalankan berulang karena nomor
 * pesanan demo bersifat tetap.
 *
 * Jalankan manual: php artisan db:seed --class=PesananSeeder
 */
class PesananSeeder extends Seeder
{
    public function run(): void
    {
        $pembeli = User::where('role', User::USER)->orderBy('id')->get();
        $produkList = Produk::where('harga', '>', 0)->get(['id', 'nama_lengkap', 'harga']);

        if ($pembeli->isEmpty() || $produkList->isEmpty()) {
            $this->command?->warn('PesananSeeder dilewati: akun customer atau produk belum tersedia.');

            return;
        }

        $metode = ['Virtual Account Bank', 'QRIS / E-Wallet', 'Kartu Kredit / Debit', 'Gerai Retail'];
        $statusPool = [
            StatusPesanan::LUNAS, StatusPesanan::LUNAS, StatusPesanan::LUNAS,
            StatusPesanan::DIPROSES, StatusPesanan::DIPROSES,
            StatusPesanan::DIKIRIM, StatusPesanan::DIKIRIM,
            StatusPesanan::SELESAI, StatusPesanan::SELESAI, StatusPesanan::SELESAI,
            StatusPesanan::MENUNGGU_PEMBAYARAN, StatusPesanan::MENUNGGU_PEMBAYARAN,
            StatusPesanan::DIBATALKAN, StatusPesanan::KEDALUWARSA,
        ];
        $terbayar = StatusPesanan::STATUS_TERBAYAR;

        $dibuat = 0;

        for ($i = 1; $i <= 60; $i++) {
            $nomor = 'INV-DEMO-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            if (Pesanan::where('nomor_pesanan', $nomor)->exists()) {
                continue;
            }

            $tanggal = now()->subDays(random_int(0, 44))->setTime(random_int(8, 20), random_int(0, 59));
            $status = $statusPool[array_rand($statusPool)];
            $user = $pembeli->random();

            $lines = [];
            $subtotal = 0;

            foreach ($produkList->random(random_int(1, 3)) as $produk) {
                $qty = random_int(1, 2);
                $subtotalBaris = $produk->harga * $qty;
                $subtotal += $subtotalBaris;

                $lines[] = [
                    'produk_id' => $produk->id,
                    'paket_id' => null,
                    'nama_produk' => $produk->nama_lengkap,
                    'nama_paket' => null,
                    'harga_satuan' => $produk->harga,
                    'qty' => $qty,
                    'is_paket_sale' => false,
                    'subtotal' => $subtotalBaris,
                ];
            }

            $lunas = in_array($status, $terbayar, true);

            $pesanan = Pesanan::create([
                'nomor_pesanan' => $nomor,
                'user_id' => $user->id,
                'status_pesanan_id' => $status,
                'nama_penerima' => $user->name,
                'no_telepon' => '0812'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
                'alamat' => 'Jl. Contoh No. '.random_int(1, 120),
                'kota' => ['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta'][array_rand([0, 1, 2, 3])],
                'kode_pos' => (string) random_int(40000, 49999),
                'catatan' => null,
                'subtotal' => $subtotal,
                'jumlah_item_paket' => 0,
                'persen_diskon' => 0,
                'nominal_diskon' => 0,
                'total' => $subtotal,
                'metode_pembayaran' => $lunas ? $metode[array_rand($metode)] : null,
                'batas_bayar_at' => $tanggal->copy()->addDay(),
                'dibayar_at' => $lunas ? $tanggal->copy()->addMinutes(random_int(5, 300)) : null,
                'dikirim_at' => in_array($status, [StatusPesanan::DIKIRIM, StatusPesanan::SELESAI], true)
                    ? $tanggal->copy()->addDay()
                    : null,
                'selesai_at' => $status === StatusPesanan::SELESAI ? $tanggal->copy()->addDays(3) : null,
            ]);

            // Samakan tanggal pesanan agar laporan per periode terlihat realistis.
            $pesanan->created_at = $tanggal;
            $pesanan->updated_at = $tanggal;
            $pesanan->save();

            $pesanan->items()->createMany($lines);
            $dibuat++;
        }

        $this->command?->info("Pesanan contoh tersimpan: {$dibuat}");
    }
}
