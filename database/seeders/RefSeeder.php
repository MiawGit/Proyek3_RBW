<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Jenis;
use App\Models\Motif;
use App\Models\RefRole;
use App\Models\Seri;
use App\Models\StatusKesiapan;
use App\Models\StatusPesanan;
use App\Models\TierDiskon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class RefSeeder extends Seeder
{
    /**
     * @param  class-string<Model>  $model
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function simpan(string $model, array $rows): void
    {
        foreach ($rows as $row) {
            $model::updateOrCreate(['id' => $row['id']], $row);
        }
    }

    public function run(): void
    {
        $this->simpan(Seri::class, [
            ['id' => 1, 'nama' => 'Black Series'],
            ['id' => 2, 'nama' => 'Classic'],
            ['id' => 3, 'nama' => 'Jumputan'],
            ['id' => 4, 'nama' => 'Lawasan Blue'],
            ['id' => 5, 'nama' => 'Lurik'],
            ['id' => 6, 'nama' => 'Pastel'],
        ]);

        $this->simpan(Jenis::class, [
            ['id' => 1, 'nama' => 'Blazer'],
            ['id' => 2, 'nama' => 'Blouse'],
            ['id' => 3, 'nama' => 'Kaftan'],
            ['id' => 4, 'nama' => 'Kimono'],
            ['id' => 5, 'nama' => 'Long Dress'],
            ['id' => 6, 'nama' => 'Midi Dress'],
            ['id' => 7, 'nama' => 'Mini Dress'],
            ['id' => 8, 'nama' => 'One Set'],
            ['id' => 9, 'nama' => 'Outerwear'],
            ['id' => 10, 'nama' => 'Rok'],
            ['id' => 11, 'nama' => 'Rok Lilit'],
            ['id' => 12, 'nama' => 'Top'],
        ]);

        $this->simpan(Motif::class, [
            ['id' => 1, 'nama' => 'Black Series'],
            ['id' => 2, 'nama' => 'Blue'],
            ['id' => 3, 'nama' => 'Indigo'],
            ['id' => 4, 'nama' => 'Jumputan'],
            ['id' => 5, 'nama' => 'Lawasan'],
            ['id' => 6, 'nama' => 'Lereng'],
            ['id' => 7, 'nama' => 'Lurik'],
            ['id' => 8, 'nama' => 'Pastel'],
        ]);

        $this->simpan(Bahan::class, [
            ['id' => 1, 'nama' => 'Bordir'],
            ['id' => 2, 'nama' => 'Brokat'],
            ['id' => 3, 'nama' => 'Chiffon'],
            ['id' => 4, 'nama' => 'Cotton'],
            ['id' => 5, 'nama' => 'Lurik'],
            ['id' => 6, 'nama' => 'Roberto Cavalli'],
            ['id' => 7, 'nama' => 'Tille'],
            ['id' => 8, 'nama' => 'Viscose'],
        ]);

        $this->simpan(RefRole::class, [
            ['id' => 1, 'nama' => 'Customer', 'keterangan' => 'Pelanggan: belanja, bayar, lihat pesanan sendiri'],
            ['id' => 2, 'nama' => 'Staff', 'keterangan' => 'Kelola kesiapan produk, stok, proses pesanan'],
            ['id' => 3, 'nama' => 'Admin', 'keterangan' => 'Semua akses termasuk paket, diskon, akun Staff, laporan'],
        ]);

        $this->simpan(StatusPesanan::class, [
            ['id' => 1, 'nama' => 'Menunggu Pembayaran', 'urutan' => 1],
            ['id' => 2, 'nama' => 'Lunas', 'urutan' => 2],
            ['id' => 3, 'nama' => 'Diproses', 'urutan' => 3],
            ['id' => 4, 'nama' => 'Dikirim', 'urutan' => 4],
            ['id' => 5, 'nama' => 'Selesai', 'urutan' => 5],
            ['id' => 6, 'nama' => 'Dibatalkan', 'urutan' => 9],
            ['id' => 7, 'nama' => 'Kedaluwarsa', 'urutan' => 9],
        ]);

        $this->simpan(StatusKesiapan::class, [
            ['id' => 1, 'nama' => 'Belum dicek'],
            ['id' => 2, 'nama' => 'Gudang'],
            ['id' => 3, 'nama' => 'Perlu cuci'],
            ['id' => 4, 'nama' => 'Siap Dijual'],
        ]);

        $this->simpan(TierDiskon::class, [
            ['id' => 1, 'min_item' => 2, 'persen_diskon' => 10],
            ['id' => 2, 'min_item' => 3, 'persen_diskon' => 15],
            ['id' => 3, 'min_item' => 4, 'persen_diskon' => 20],
        ]);
    }
}
