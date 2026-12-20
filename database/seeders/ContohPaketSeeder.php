<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH yang sama dengan prototipe (stok, stok lama, populer, kesiapan).
 * Bukan data asli toko. Jalankan manual:
 * php artisan db:seed --class=ContohPaketSeeder
 */
class ContohPaketSeeder extends Seeder
{
    public function run(): void
    {
        // Slug produk yang sama dengan daftar di prototipe.
        $stokLama = ['blue-meisya-rok-2', 'blue-meisya-rok-lilit', 'blue-nova-outerwear', 'blue-sifa-blouse', 'blue-viona-top', 'blue-zoe-kimono', 'jumputan-clara-blouse', 'jumputan-grace-blouse', 'jumputan-milla-kaftan', 'jumputan-mulfi-outerwear', 'lawasan-astilbe-midi-dress-2', 'lawasan-dahlia-blouse', 'lawasan-emely-midi-dress', 'lawasan-grace-blouse-2', 'lawasan-lilly-blouse'];
        $populer = ['black-series-attyra-long-dress', 'black-series-grace-blouse', 'blue-diandra-one-set'];
        $gudang = ['black-series-graze-midi-dress', 'jumputan-milla-kaftan', 'lawasan-lilly-blouse'];
        $cuci = ['lawasan-dahlia-blouse'];
        $semua = ['black-series-attyra-long-dress', 'black-series-attyra-midi-dress', 'black-series-chloe-midi-dress', 'black-series-grace-blouse', 'black-series-graze-long-dress', 'black-series-graze-midi-dress', 'blue-arumi-blouse', 'blue-diandra-one-set', 'blue-grazella-blazer', 'blue-meisya-rok-2', 'blue-meisya-rok-lilit', 'blue-nova-outerwear', 'blue-prisly-blazer', 'blue-sifa-blouse', 'blue-viona-top', 'blue-zoe-kimono', 'indigo-allamanda-outerwear', 'jumputan-ainsley-kaftan', 'jumputan-clara-blouse', 'jumputan-grace-blouse', 'jumputan-jocelyn-midi-dress', 'jumputan-livy-outerwear', 'jumputan-milla-kaftan', 'jumputan-mulfi-outerwear', 'lawasan-amarilis-one-set', 'lawasan-astilbe-midi-dress-2', 'lawasan-dahlia-blouse', 'lawasan-emely-midi-dress', 'lawasan-garberra-blazer', 'lawasan-grace-blouse-2', 'lawasan-lilly-blouse'];

        foreach ($semua as $i => $slug) {
            $lama = in_array($slug, $stokLama, true);

            Produk::where('slug', $slug)->update([
                'jenis_stok' => $lama ? 'Stok Lama' : 'Reguler',
                'populer' => in_array($slug, $populer, true),
                'stok' => $lama ? (($i * 7) % 4) + 1 : (($i * 5) % 7) + 2,
                // 2 = Gudang, 3 = Perlu cuci, 4 = Siap Dijual
                'status_kesiapan_id' => in_array($slug, $gudang, true) ? 2 : (in_array($slug, $cuci, true) ? 3 : 4),
            ]);
        }
    }
}
