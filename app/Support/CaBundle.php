<?php

namespace App\Support;

class CaBundle
{
    /** Cari bundle CA yang bisa dipakai cURL/Guzzle di mesin ini. */
    public static function path(): ?string
    {
        $kandidat = [
            storage_path('app/cacert.pem'),
            ini_get('curl.cainfo') ?: null,
            ini_get('openssl.cafile') ?: null,
            'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt',
            'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt',
        ];

        foreach ($kandidat as $path) {
            if ($path && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public static function httpOptions(): array
    {
        $path = self::path();

        return $path ? ['verify' => $path] : [];
    }
}
