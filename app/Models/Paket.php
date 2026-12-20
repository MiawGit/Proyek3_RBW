<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    protected $table = 'paket';

    protected $fillable = [
        'slug',
        'nama',
        'deskripsi',
        'persen_diskon',
        'harga_paket',
        'aktif',
    ];

    protected $casts = [
        'persen_diskon' => 'float',
        'harga_paket' => 'integer',
        'aktif' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaketItem::class, 'paket_id')->orderBy('id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true)->has('items');
    }

    /** Total harga normal mengikuti harga terbaru tiap produk di dalam paket. */
    public function getHargaNormalAttribute(): int
    {
        $this->loadMissing('items.produk');

        return (int) $this->items->sum(fn ($item) => ($item->produk?->harga ?? 0) * $item->qty);
    }

    /** Harga jual paket setelah diskon atau harga khusus paket. */
    public function getHargaJualAttribute(): int
    {
        $normal = $this->harga_normal;

        if ($this->harga_paket !== null) {
            return min($this->harga_paket, $normal);
        }

        $diskon = (int) round(($normal * $this->persen_diskon) / 100);

        return max(0, $normal - $diskon);
    }

    public function getNominalDiskonAttribute(): int
    {
        return max(0, $this->harga_normal - $this->harga_jual);
    }

    public function getPersenHematAttribute(): int
    {
        $normal = $this->harga_normal;

        if ($normal <= 0) {
            return 0;
        }

        return (int) round(($this->nominal_diskon / $normal) * 100);
    }

    /** Maksimal paket yang bisa dibeli berdasarkan stok terkecil komponen paket (null = belum dibatasi stok). */
    public function getStokTersediaAttribute(): ?int
    {
        $this->loadMissing('items.produk');

        $batas = null;
        foreach ($this->items as $item) {
            $produk = $item->produk;
            if (! $produk) {
                return 0;
            }
            if ($produk->stok !== null) {
                $bisa = intdiv($produk->stok, max(1, $item->qty));
                $batas = $batas === null ? $bisa : min($batas, $bisa);
            }
        }

        return $batas;
    }

    public function tersediaUntukCustomer(): bool
    {
        if (! $this->aktif || $this->items->isEmpty()) {
            return false;
        }

        $stok = $this->stok_tersedia;

        return $stok === null || $stok > 0;
    }
}
