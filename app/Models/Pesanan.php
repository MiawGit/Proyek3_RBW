<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = ['kode', 'user_id', 'status_pesanan_id', 'total_harga', 'tanggal_pesanan'];

    protected function casts(): array
    {
        return [
            'tanggal_pesanan' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function statusPesanan(): BelongsTo
    {
        return $this->belongsTo(StatusPesanan::class, 'status_pesanan_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PesananItem::class, 'pesanan_id');
    }
}
