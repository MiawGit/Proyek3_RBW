<?php

namespace Database\Seeders;

use App\Models\Paket;
use App\Models\PaketItem;
use App\Models\Produk;
use Illuminate\Database\Seeder;

/**
 * Paket bundling pilihan yang tampil di bagian paling atas katalog.
 * Aman dijalankan berulang (upsert berdasarkan slug).
 *
 * Jalankan: php artisan db:seed --class=PaketSeeder
 */
class PaketSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            [
                'slug' => 'paket-lawasan-biru',
                'nama' => 'Paket Lawasan Biru',
                'deskripsi' => 'Blazer biru koleksi baru berpadu blouse & rok pilihan gudang — tampil serasi tanpa perlu memilih satu per satu.',
                'persen_diskon' => 20,
                'items' => [
                    ['blue-grazella-blazer', PaketItem::PERAN_STOK_BARU],
                    ['blue-sifa-blouse', PaketItem::PERAN_STOK_LAMA],
                    ['blue-meisya-rok-lilit', PaketItem::PERAN_STOK_LAMA],
                ],
            ],
            [
                'slug' => 'paket-jumputan-hemat',
                'nama' => 'Paket Jumputan Hemat',
                'deskripsi' => 'Midi dress Jumputan terbaru lengkap dengan blouse dan outer bergaya gudang untuk tampilan sehari-hari.',
                'persen_diskon' => 20,
                'items' => [
                    ['jumputan-jocelyn-midi-dress', PaketItem::PERAN_STOK_BARU],
                    ['jumputan-clara-blouse', PaketItem::PERAN_STOK_LAMA],
                    ['jumputan-mulfi-outerwear', PaketItem::PERAN_STOK_LAMA],
                ],
            ],
            [
                'slug' => 'paket-black-series-signature',
                'nama' => 'Paket Black Series Signature',
                'deskripsi' => 'Dua koleksi ikonik Black Series — Grace Blouse dan Attyra Midi Dress — dalam satu harga spesial.',
                'persen_diskon' => 15,
                'items' => [
                    ['black-series-grace-blouse', PaketItem::PERAN_STOK_BARU],
                    ['black-series-attyra-midi-dress', PaketItem::PERAN_STOK_BARU],
                ],
            ],
            [
                'slug' => 'paket-classic-elegan',
                'nama' => 'Paket Classic Elegan',
                'deskripsi' => 'One set Amarilis dipadukan blouse Lawasan pilihan. Tampilan anggun untuk acara spesial.',
                'persen_diskon' => 20,
                'items' => [
                    ['lawasan-amarilis-one-set', PaketItem::PERAN_STOK_BARU],
                    ['lawasan-dahlia-blouse', PaketItem::PERAN_STOK_LAMA],
                    ['lawasan-lilly-blouse', PaketItem::PERAN_STOK_LAMA],
                ],
            ],
        ];

        foreach ($daftar as $data) {
            $paket = Paket::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'nama' => $data['nama'],
                    'deskripsi' => $data['deskripsi'],
                    'persen_diskon' => $data['persen_diskon'],
                    'harga_paket' => null,
                    'aktif' => true,
                ]
            );

            $paket->items()->delete();

            foreach ($data['items'] as [$slugProduk, $peran]) {
                $produk = Produk::where('slug', $slugProduk)->first();

                if (! $produk) {
                    $this->command?->warn("Produk {$slugProduk} tidak ditemukan, dilewati.");

                    continue;
                }

                $paket->items()->create([
                    'produk_id' => $produk->id,
                    'qty' => 1,
                    'peran' => $peran,
                ]);
            }
        }
    }
}
