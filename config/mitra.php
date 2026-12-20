<?php

return [
    'website' => env('MITRA_WEBSITE', 'https://rumahbatikwijaya.co.id/'),
    // Format internasional tanpa "+". Pastikan nomor ini benar nomor WhatsApp mitra.
    'whatsapp' => env('MITRA_WHATSAPP', '6281322106051'),
    // BR-01. Aktifkan (true) setelah toko mengisi stok dan status kesiapan.
    'hanya_siap_jual' => (bool) env('KATALOG_HANYA_SIAP_JUAL', false),
];
