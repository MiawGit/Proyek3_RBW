<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jenis extends Model
{
    protected $table = 'ref_jenis';

    public $timestamps = false;

    protected $fillable = ['id', 'nama'];

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'jenis_id');
    }
}
