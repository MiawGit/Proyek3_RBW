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
        if ($secret === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
            if (! isset($data[$k]) || ! is_scalar($data[$k])) {
                return false;
            }
        }

        $harus = hash('sha512', (string) $data['order_id'].(string) $data['status_code'].(string) $data['gross_amount'].$secret);

        return hash_equals($harus, (string) $data['signature_key']);
    }

    /** Ubah status Midtrans jadi status pesanan. null = abaikan. */
    public static function dari(string $transaksi, ?string $fraud = null): ?string
    {
        return match ($transaksi) {
            'settlement' => self::DIBAYAR,
            'capture' => ($fraud === null || $fraud === 'accept') ? self::DIBAYAR : self::MENUNGGU,
            'pending', 'authorize' => self::MENUNGGU,
            'deny', 'cancel', 'expire', 'failure', 'chargeback', 'partial_chargeback' => self::GAGAL,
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

    public static function label(string $status): string
    {
        return match ($status) {
            self::MENUNGGU => 'Menunggu Pembayaran',
            self::DIBAYAR => 'Dibayar',
            self::GAGAL => 'Gagal / Kedaluwarsa',
            self::REFUND => 'Dikembalikan',
            default => ucfirst($status),
        };
    }
}
