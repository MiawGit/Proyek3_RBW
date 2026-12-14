<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TokoProduk extends Model
{
    protected $table = 'toko_produk';
    protected $guarded = [];
    protected $casts = ['harga' => 'integer', 'stok' => 'integer'];

    /** stok null = belum diisi pemilik toko, sementara dianggap tersedia. */
    public function cukup(int $jumlah): bool
    {
        return $this->stok === null || $this->stok >= $jumlah;
    }
}
