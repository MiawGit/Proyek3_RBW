<?php
// Uji logika inti tanpa Laravel: php tests/uji_mandiri.php
require __DIR__.'/../app/Support/StatusPembayaran.php';
require __DIR__.'/../app/Support/ProdukParser.php';

use App\Support\ProdukParser;
use App\Support\StatusPembayaran as S;

$gagal = 0;
function cek(string $nama, bool $ok): void {
    global $gagal;
    echo ($ok ? 'OK    ' : 'GAGAL ').$nama.PHP_EOL;
    $gagal += $ok ? 0 : 1;
}

$n = ['order_id' => 'RBW-1', 'status_code' => '200', 'gross_amount' => '375000.00'];
$n['signature_key'] = hash('sha512', 'RBW-1200375000.00rahasia');
cek('signature benar diterima', S::signatureValid($n, 'rahasia'));
cek('signature kunci salah ditolak', ! S::signatureValid($n, 'lain'));
cek('nominal diubah ditolak', ! S::signatureValid(['gross_amount' => '1.00'] + $n, 'rahasia'));
cek('data kosong ditolak', ! S::signatureValid([], 'rahasia'));
cek('settlement = dibayar', S::dari('settlement') === S::DIBAYAR);
cek('capture challenge = menunggu', S::dari('capture', 'challenge') === S::MENUNGGU);
cek('expire = gagal', S::dari('expire') === S::GAGAL);
cek('notifikasi dobel tidak diproses', ! S::bolehPindah(S::DIBAYAR, S::DIBAYAR));
cek('dibayar tidak mundur ke menunggu', ! S::bolehPindah(S::DIBAYAR, S::MENUNGGU));
cek('dibayar bisa refund', S::bolehPindah(S::DIBAYAR, S::REFUND));

// HTML tiruan berstruktur WooCommerce standar, BUKAN salinan situs asli.
$html = '<h1 class="product_title entry-title">“Pastel” – Lyppa Blouse</h1>
<div class="summary entry-summary"><p class="price"><span class="woocommerce-Price-amount amount"><bdi><span>Rp</span>375.000</bdi></span></p></div>
<div class="woocommerce-product-gallery__image"><a href="https://contoh.test/a.jpg"></a></div>
<div class="related"><span class="price"><span class="woocommerce-Price-amount">Rp999.000</span></span></div>
<a href="https://rumahbatikwijaya.co.id/product/pastel-lyppa-blouse/">x</a>';
$p = ProdukParser::produk($html);
cek('parser nama (UTF-8)', $p['nama'] === '“Pastel” – Lyppa Blouse');
cek('parser harga, bukan related', $p['harga'] === 375000);
cek('parser gambar', $p['gambar'] === 'https://contoh.test/a.jpg');
cek('parser tautan', isset(ProdukParser::tautan($html)['pastel-lyppa-blouse']));
cek('halaman tanpa produk = null', ProdukParser::produk('<p>404</p>') === null);
exit($gagal ? 1 : 0);
