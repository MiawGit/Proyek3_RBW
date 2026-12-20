<?php

namespace App\Console\Commands;

use App\Models\TokoProduk;
use App\Support\CaBundle;
use App\Support\ProdukParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ScrapeBatik extends Command
{
    protected $signature = 'batik:scrape {--limit=0 : Batasi jumlah produk (untuk coba-coba)}';
    protected $description = 'Perbarui nama, harga, dan gambar produk dari rumahbatikwijaya.co.id';

    private const SITUS = 'https://rumahbatikwijaya.co.id';

    public function handle(): int
    {
        // Sumber daftar URL: data awal dari sketsa + halaman katalog (produk baru).
        $daftar = TokoProduk::whereNotNull('url_sumber')->pluck('url_sumber', 'slug')->all();

        for ($hal = 1; $hal <= 20; $hal++) {
            $respon = $this->ambil(self::SITUS.'/shop/'.($hal > 1 ? "page/{$hal}/" : ''));
            if (! $respon) {
                break;
            }
            $baru = array_diff_key(ProdukParser::tautan($respon), $daftar);
            if ($hal > 1 && ! $baru) {
                break;
            }
            $daftar += $baru;
        }

        if ($this->option('limit') > 0) {
            $daftar = array_slice($daftar, 0, (int) $this->option('limit'), true);
        }

        $berhasil = 0;
        foreach ($daftar as $slug => $url) {
            $html = $this->ambil($url);
            $data = $html ? ProdukParser::produk($html) : null;

            if (! $data) {
                $this->warn("Lewati: {$url}");
                continue;
            }

            // Stok tidak disentuh karena diisi pemilik toko.
            TokoProduk::updateOrCreate(['slug' => $slug], $data + ['url_sumber' => $url]);
            $this->line("{$data['nama']} - Rp".number_format($data['harga'], 0, ',', '.'));
            $berhasil++;
        }

        $this->info("Selesai: {$berhasil} dari ".count($daftar).' produk.');

        return $berhasil > 0 ? self::SUCCESS : self::FAILURE;
    }

    private function ambil(string $url): ?string
    {
        sleep(1); // jangan membebani server toko

        $opsi = array_merge(['timeout' => 30], CaBundle::httpOptions());

        try {
            $respon = Http::withUserAgent('TugasKuliahPolban/1.0')
                ->withOptions($opsi)
                ->get($url);
        } catch (\Throwable $e) {
            $this->warn($e->getMessage());

            return null;
        }

        return $respon->successful() ? $respon->body() : null;
    }
}
