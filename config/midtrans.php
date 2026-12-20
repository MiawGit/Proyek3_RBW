<?php

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    // Signature notifikasi Midtrans = SHA512(order_id + status_code + gross_amount + Server Key).
    // Tidak perlu key terpisah untuk akun Midtrans saat ini.
    'signature_key' => env('MIDTRANS_SERVER_KEY'),

    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
];
