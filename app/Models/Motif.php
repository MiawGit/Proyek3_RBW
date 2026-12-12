<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motif extends Model
{
    protected $table = 'ref_motif';

    public $timestamps = false;

    protected $fillable = ['id', 'nama'];

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'motif_id');
    }
}
