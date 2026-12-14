<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;

/** Parser halaman produk WooCommerce (rumahbatikwijaya.co.id). */
class ProdukParser
{
    private static function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    private static function kelas(string $nama): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' {$nama} ')";
    }

    public static function produk(string $html): ?array
    {
        $x = self::xpath($html);
        $teks = fn (string $q) => trim($x->query($q)->item(0)?->textContent ?? '');

        $nama = $teks('//h1['.self::kelas('product_title').']');

        // Hanya harga di ringkasan produk, bukan harga "related products".
        // Kalau ada harga coret, ambil harga baru di dalam <ins>.
        $dasar = '(//*['.self::kelas('summary').']//*['.self::kelas('price').'])[1]';
        $harga = $teks($dasar.'//ins//*['.self::kelas('woocommerce-Price-amount').']')
            ?: $teks($dasar.'//*['.self::kelas('woocommerce-Price-amount').']');
        $harga = (int) preg_replace('/\D/', '', $harga);

        if ($nama === '' || $harga === 0) {
            return null;
        }

        $gambar = $teks('(//*['.self::kelas('woocommerce-product-gallery__image').']//a/@href)[1]');

        return ['nama' => $nama, 'harga' => $harga, 'gambar' => $gambar ?: null];
    }

    /** Semua tautan /product/... dari halaman katalog. */
    public static function tautan(string $html): array
    {
        $hasil = [];
        foreach (self::xpath($html)->query('//a/@href') as $a) {
            if (preg_match('~^https://rumahbatikwijaya\.co\.id/product/([^/?#]+)/$~', $a->value, $m)) {
                $hasil[$m[1]] = $a->value;
            }
        }

        return $hasil;
    }
}
