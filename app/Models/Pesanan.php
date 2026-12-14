<?php

namespace App\Models;

use App\Support\StatusPembayaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $guarded = [];
    protected $casts = ['total' => 'integer', 'dibayar_pada' => 'datetime'];

    public function item()
    {
        return $this->hasMany(PesananItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    /** Dipakai webhook maupun cek status. Aman dipanggil berulang kali. */
    public function terapkanStatus(array $data): void
    {
        $baru = StatusPembayaran::dari($data['transaction_status'] ?? '', $data['fraud_status'] ?? null);

        if ($baru === null) {
            return;
        }

        DB::transaction(function () use ($baru, $data) {
            $p = self::whereKey($this->id)->lockForUpdate()->first();

            if (! StatusPembayaran::bolehPindah($p->status, $baru)) {
                return;
            }

            $arah = match (true) {
                $baru === StatusPembayaran::DIBAYAR => -1,
                $p->status === StatusPembayaran::DIBAYAR => 1,
                default => 0,
            };

            if ($arah !== 0) {
                foreach ($p->item as $i) {
                    Produk::whereKey($i->produk_id)->whereNotNull('stok')
                        ->increment('stok', $arah * $i->jumlah);
                }
            }

            $p->update([
                'status' => $baru,
                'metode_bayar' => $data['payment_type'] ?? $p->metode_bayar,
                'dibayar_pada' => $baru === StatusPembayaran::DIBAYAR ? now() : $p->dibayar_pada,
            ]);
        });

        $this->refresh();
    }
}
