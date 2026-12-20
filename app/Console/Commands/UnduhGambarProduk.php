<?php

namespace App\Console\Commands;

use App\Models\Produk;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

class UnduhGambarProduk extends Command
{
    protected $signature = 'produk:unduh-gambar {--ulang : Unduh ulang foto yang sudah ada}';

    protected $description = 'Unduh foto utama tiap produk dari website mitra (url_sumber)';

    public function handle(): int
    {
        $folder = public_path('images/produk');
        File::ensureDirectoryExists($folder);

        $gagal = [];
        $berhasil = 0;

        foreach (Produk::whereNotNull('url_sumber')->orderBy('id')->get() as $produk) {
            if ($produk->gambar_url && ! $this->option('ulang')) {
                continue;
            }

            try {
                $html = Http::timeout(30)->retry(2, 1000)->get($produk->url_sumber)->throw()->body();
                $url = $this->cariGambar($html) ?? throw new \RuntimeException('foto tidak ditemukan di halaman');
                $respons = Http::timeout(60)->retry(2, 1000)->get($this->amankanUrl($url))->throw();

                $ext = match (@getimagesizefromstring($respons->body())['mime'] ?? '') {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => throw new \RuntimeException('berkas bukan gambar'),
                };

                File::delete(array_map(fn ($e) => "{$folder}/{$produk->slug}.{$e}", ['jpg', 'jpeg', 'png', 'webp']));
                File::put("{$folder}/{$produk->slug}.{$ext}", $respons->body());

                $berhasil++;
                $this->line("OK     {$produk->slug}");
                usleep(500_000); // jeda agar server mitra tidak terbebani
            } catch (Throwable $e) {
                $gagal[] = $produk->slug;
                $this->warn("GAGAL  {$produk->slug}: {$e->getMessage()}");
            }
        }

        $this->info("Selesai. Berhasil: {$berhasil}, gagal: ".count($gagal));

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    private function cariGambar(string $html): ?string
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        // Galeri WooCommerce lebih akurat daripada og:image (yang bisa berupa logo).
        foreach ([
            '//*[contains(@class,"woocommerce-product-gallery__image")]//a/@href',
            '//meta[@property="og:image"]/@content',
        ] as $pola) {
            $hasil = $xpath->query($pola);

            if ($hasil && $hasil->length && trim($hasil->item(0)->nodeValue) !== '') {
                return trim($hasil->item(0)->nodeValue);
            }
        }

        return null;
    }

    /** Meng-encode karakter non-ASCII (mis. tanda "–" pada nama berkas). */
    private function amankanUrl(string $url): string
    {
        return preg_replace_callback('/[^\x21-\x7E]+/', fn ($m) => rawurlencode($m[0]), $url);
    }
}
