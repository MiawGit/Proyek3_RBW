<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
