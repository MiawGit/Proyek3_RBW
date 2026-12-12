<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TierDiskon extends Model
{
    protected $table = 'ref_tier_diskon';

    public $timestamps = false;

    protected $fillable = ['id', 'min_item', 'persen_diskon'];
}
