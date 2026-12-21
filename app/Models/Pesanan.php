<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'nomor_pesanan',
        'user_id',
        'status_pesanan_id',
        'nama_penerima',
        'no_telepon',
        'alamat',
        'kota',
        'kode_pos',
        'catatan',
        'subtotal',
        'jumlah_item_paket',
        'persen_diskon',
        'nominal_diskon',
        'total',
        'metode_pembayaran',
        'snap_token',
        'snap_url',
        'nomor_resi',
        'batas_bayar_at',
        'dibayar_at',
        'dikirim_at',
        'selesai_at',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'jumlah_item_paket' => 'integer',
        'persen_diskon' => 'float',
        'nominal_diskon' => 'integer',
        'total' => 'integer',
        'batas_bayar_at' => 'datetime',
        'dibayar_at' => 'datetime',
        'dikirim_at' => 'datetime',
        'selesai_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'nomor_pesanan';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusPesanan::class, 'status_pesanan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PesananItem::class, 'pesanan_id');
    }

    /** Kembalikan stok produk saat pesanan dibatalkan (BR-10) atau kedaluwarsa (BR-08). */
    public function kembalikanStok(): void
    {
        $this->loadMissing('items.produk');

        foreach ($this->items as $item) {
            if ($item->produk && $item->produk->stok !== null) {
                $item->produk->increment('stok', $item->qty);
            }
        }
    }

    /**
     * Terapkan status pembayaran dari Midtrans (webhook maupun cek status).
     * Aman dipanggil berulang kali: hanya pesanan yang masih menunggu pembayaran
     * yang diproses, sehingga stok tidak pernah dikembalikan dua kali.
     */
    public function terapkanStatusMidtrans(array $data): void
    {
        $transaksi = (string) ($data['transaction_status'] ?? '');
        $fraud = isset($data['fraud_status']) ? (string) $data['fraud_status'] : null;
        $paymentType = isset($data['payment_type']) ? (string) $data['payment_type'] : null;

        DB::transaction(function () use ($transaksi, $fraud, $paymentType) {
            $p = self::whereKey($this->id)->lockForUpdate()->first();

            if (! $p || (int) $p->status_pesanan_id !== StatusPesanan::MENUNGGU_PEMBAYARAN) {
                return;
            }

            $lunas = $transaksi === 'settlement'
                || ($transaksi === 'capture' && ($fraud === null || $fraud === 'accept'));

            if ($lunas) {
                $p->update([
                    'status_pesanan_id' => StatusPesanan::LUNAS,
                    'metode_pembayaran' => self::labelMetode($paymentType) ?? $p->metode_pembayaran,
                    'dibayar_at' => $p->dibayar_at ?? now(),
                ]);

                return;
            }

            if ($transaksi === 'expire') {
                $p->update(['status_pesanan_id' => StatusPesanan::KEDALUWARSA]);
                $p->kembalikanStok();

                return;
            }

            if (in_array($transaksi, ['deny', 'cancel', 'failure', 'chargeback', 'partial_chargeback'], true)) {
                $p->update(['status_pesanan_id' => StatusPesanan::DIBATALKAN]);
                $p->kembalikanStok();
            }
        });

        $this->refresh();
    }

    /** Samakan jenis pembayaran Midtrans dengan pilihan metode yang dipakai aplikasi. */
    public static function labelMetode(?string $paymentType): ?string
    {
        if ($paymentType === null || $paymentType === '') {
            return null;
        }

        return match (true) {
            in_array($paymentType, ['qris', 'gopay', 'shopeepay', 'dana', 'ovo', 'linkaja'], true) => 'QRIS / E-Wallet',
            in_array($paymentType, ['bank_transfer', 'echannel', 'permata', 'bca_va', 'bni_va', 'bri_va', 'cimb_va', 'mandiri_va'], true) => 'Virtual Account Bank',
            $paymentType === 'credit_card' => 'Kartu Kredit / Debit',
            in_array($paymentType, ['cstore', 'alfamart', 'indomaret'], true) => 'Gerai Retail',
            default => $paymentType,
        };
    }
}
