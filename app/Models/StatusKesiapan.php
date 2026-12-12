<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusKesiapan extends Model
{
    protected $table = 'ref_status_kesiapan';

    public $timestamps = false;

    protected $fillable = ['id', 'nama'];

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'status_kesiapan_id');
    }
}
