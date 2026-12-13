<?php

namespace Database\Seeders;

use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;

class PesananSeeder extends Seeder
{
    public function run(): void
    {
        $produkList = Produk::query()->select('id', 'harga')->get();

        if ($produkList->isEmpty()) {
            $this->command?->warn('PesananSeeder dilewati: belum ada data produk.');

            return;
        }

        $pembeli = User::where('email', 'user@rbw.test')->first();

        // Kolam status agar laporan terlihat realistis (didominasi status terbayar/selesai).
        $statusPool = [1, 2, 2, 3, 3, 4, 4, 5, 5, 5];
        $totalPesanan = 40;

        for ($i = 1; $i <= $totalPesanan; $i++) {
            $tanggal = now()
                ->subDays(rand(0, 13))
                ->setTime(rand(8, 20), rand(0, 59), 0);

            $pesanan = Pesanan::create([
                'kode' => 'RBW-'.$tanggal->format('ymd').'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'user_id' => $pembeli?->id,
                'status_pesanan_id' => $statusPool[array_rand($statusPool)],
                'total_harga' => 0,
                'tanggal_pesanan' => $tanggal,
            ]);

            $total = 0;
            foreach ($produkList->random(rand(1, 3)) as $produk) {
                $qty = rand(1, 2);
                $subtotal = $produk->harga * $qty;

                PesananItem::create([
                    'pesanan_id' => $pesanan->id,
                    'produk_id' => $produk->id,
                    'qty' => $qty,
                    'harga_satuan' => $produk->harga,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $pesanan->update(['total_harga' => $total]);
        }

        $this->command?->info('Pesanan contoh tersimpan: '.$totalPesanan);
    }
}
