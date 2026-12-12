<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefRole extends Model
{
    protected $table = 'ref_role';

    public $timestamps = false;

    protected $fillable = ['id', 'nama', 'keterangan'];
}
