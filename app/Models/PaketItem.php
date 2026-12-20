<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaketItem extends Model
{
    public const PERAN_STOK_BARU = 'stok_baru';
    public const PERAN_STOK_LAMA = 'stok_lama';

    protected $table = 'paket_item';

    protected $fillable = [
        'paket_id',
        'produk_id',
        'qty',
        'peran',
    ];

    protected $casts = [
        'qty' => 'integer',
    ];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class, 'paket_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
