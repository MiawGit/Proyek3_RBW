<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TokoPesananItem extends Model
{
    protected $table = 'toko_pesanan_item';
    protected $guarded = [];
    protected $casts = ['harga' => 'integer', 'jumlah' => 'integer'];

    public function produk()
    {
        return $this->belongsTo(TokoProduk::class, 'produk_id');
    }
}
