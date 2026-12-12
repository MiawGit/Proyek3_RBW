<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seri extends Model
{
    protected $table = 'ref_seri';

    public $timestamps = false;

    protected $fillable = ['id', 'nama'];

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'seri_id');
    }
}
