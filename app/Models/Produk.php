<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'slug',
        'nama_lengkap',
        'nama_model',
        'motif_id',
        'jenis_id',
        'seri_id',
        'bahan_utama_id',
        'bahan_kombinasi_id',
        'ukuran',
        'harga',
        'harga_maks',
        'berat_g',
        'lingkar_badan_cm',
        'panjang_baju_cm',
        'lingkar_lengan_cm',
        'lingkar_ketiak_cm',
        'panjang_lengan_cm',
        'panjang_samping_cm',
        'lingkar_pinggang_cm',
        'panjang_rok_cm',
        'panjang_scarf_cm',
        'jenis_stok',
        'stok',
        'status_kesiapan_id',
        'url_sumber',
        'catatan_data',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seri(): BelongsTo
    {
        return $this->belongsTo(Seri::class, 'seri_id');
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(Jenis::class, 'jenis_id');
    }

    public function motif(): BelongsTo
    {
        return $this->belongsTo(Motif::class, 'motif_id');
    }

    public function bahanUtama(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_utama_id');
    }

    public function bahanKombinasi(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_kombinasi_id');
    }

    public function statusKesiapan(): BelongsTo
    {
        return $this->belongsTo(StatusKesiapan::class, 'status_kesiapan_id');
    }
}
