<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusPesanan extends Model
{
    protected $table = 'ref_status_pesanan';

    public $timestamps = false;

    protected $fillable = ['id', 'nama', 'urutan'];
}
