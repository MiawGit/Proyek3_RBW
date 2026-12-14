<?php

namespace App\Support;

class StatusPembayaran
{
    public const MENUNGGU = 'menunggu';
    public const DIBAYAR = 'dibayar';
    public const GAGAL = 'gagal';
    public const REFUND = 'refund';

    public static function signatureValid(array $data, string $secret): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
            if (! isset($data[$k]) || ! is_string($data[$k])) {
                return false;
            }
        }

        $harus = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$secret);

        return hash_equals($harus, $data['signature_key']);
    }

    /** Ubah status Midtrans jadi status pesanan. null = abaikan. */
    public static function dari(string $transaksi, ?string $fraud = null): ?string
    {
        return match ($transaksi) {
            'settlement' => self::DIBAYAR,
            'capture' => ($fraud === null || $fraud === 'accept') ? self::DIBAYAR : self::MENUNGGU,
            'pending', 'authorize' => self::MENUNGGU,
            'deny', 'cancel', 'expire', 'failure' => self::GAGAL,
            'refund', 'partial_refund' => self::REFUND,
            default => null,
        };
    }

    /** Notifikasi bisa datang tidak berurutan, jadi status tidak boleh mundur sembarangan. */
    public static function bolehPindah(string $lama, string $baru): bool
    {
        return match ($lama) {
            self::MENUNGGU => $baru !== self::MENUNGGU,
            self::GAGAL => $baru === self::DIBAYAR,
            self::DIBAYAR => in_array($baru, [self::REFUND, self::GAGAL], true),
            default => false,
        };
    }
}
