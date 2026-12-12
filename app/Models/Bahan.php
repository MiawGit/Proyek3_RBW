<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    protected $table = 'ref_bahan';

    public $timestamps = false;

    protected $fillable = ['id', 'nama'];
}
