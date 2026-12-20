<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatusPesanan extends Model
{
    public const MENUNGGU_PEMBAYARAN = 1;
    public const LUNAS = 2;
    public const DIPROSES = 3;
    public const DIKIRIM = 4;
    public const SELESAI = 5;
    public const DIBATALKAN = 6;
    public const KEDALUWARSA = 7;

    public const STATUS_TERBAYAR = [
        self::LUNAS,
        self::DIPROSES,
        self::DIKIRIM,
        self::SELESAI,
    ];

    protected $table = 'ref_status_pesanan';

    public $timestamps = false;

    protected $fillable = ['id', 'nama', 'urutan'];
}
