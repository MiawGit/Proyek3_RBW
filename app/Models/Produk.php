<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'populer',
    ];

    protected $casts = [
        'harga' => 'integer',
        'harga_maks' => 'integer',
        'stok' => 'integer',
        'populer' => 'boolean',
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

    public function paketItems(): HasMany
    {
        return $this->hasMany(PaketItem::class, 'produk_id');
    }

    public const STOK_LAMA = 'Stok Lama';

    /** Anggota Paket Sale: stok lama dan bukan produk populer (BR-04). */
    public function scopeSale(Builder $query): Builder
    {
        return $query->where('jenis_stok', self::STOK_LAMA)->where('populer', false);
    }

    public function scopeReguler(Builder $query): Builder
    {
        return $query->where(fn ($w) => $w->whereNull('jenis_stok')
            ->orWhere('jenis_stok', '!=', self::STOK_LAMA)
            ->orWhere('populer', true));
    }

    /** BR-01: hanya Siap Dijual dan ada stok, bila aturan sudah diaktifkan. */
    public function scopeTampil(Builder $query): Builder
    {
        if (! config('mitra.hanya_siap_jual')) {
            return $query;
        }

        return $query->where('stok', '>', 0)
            ->whereHas('statusKesiapan', fn ($s) => $s->where('nama', 'Siap Dijual'));
    }

    public function getSaleAttribute(): bool
    {
        return $this->jenis_stok === self::STOK_LAMA && ! $this->populer;
    }

    public static function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    /** Alamat foto produk bila berkasnya ada di public/images/produk. */
    public function getGambarUrlAttribute(): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "images/produk/{$this->slug}.{$ext}";

            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }
}
