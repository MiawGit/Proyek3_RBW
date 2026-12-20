<?php

namespace App\Services;

use App\Models\Paket;
use App\Models\Produk;
use Illuminate\Support\Collection;

class KeranjangService
{
    private const KEY_PRODUK = 'keranjang';
    private const KEY_PAKET = 'keranjang_paket';

    /** @return array<int, int> */
    public function mentahProduk(): array
    {
        $raw = session(self::KEY_PRODUK, []);

        return is_array($raw) ? $raw : [];
    }

    /** @return array<int, int> */
    public function mentahPaket(): array
    {
        $raw = session(self::KEY_PAKET, []);

        return is_array($raw) ? $raw : [];
    }

    /** Ubah jumlah produk satuan dengan validasi ketersediaan (BR-01) dan stok gabungan (BR-02). */
    public function setJumlahProduk(Produk $produk, int $qty): array
    {
        $keranjang = $this->mentahProduk();

        if ($qty <= 0) {
            unset($keranjang[$produk->id]);
            session([self::KEY_PRODUK => $keranjang]);

            return ['ok' => true, 'pesan' => "{$produk->nama_lengkap} dihapus dari keranjang."];
        }

        if (! Produk::tampil()->whereKey($produk->id)->exists()) {
            return ['ok' => false, 'pesan' => 'Produk belum siap dijual atau tidak tersedia (BR-01).'];
        }

        $keranjang[$produk->id] = $qty;
        if ($pesan = $this->cekStokGabungan($keranjang, $this->mentahPaket())) {
            return ['ok' => false, 'pesan' => $pesan];
        }

        session([self::KEY_PRODUK => $keranjang]);

        return ['ok' => true, 'pesan' => "{$produk->nama_lengkap} ditambahkan ke keranjang."];
    }

    public function tambahProduk(Produk $produk, int $delta = 1): array
    {
        $saatIni = (int) ($this->mentahProduk()[$produk->id] ?? 0);

        return $this->setJumlahProduk($produk, $saatIni + $delta);
    }

    public function hapusProduk(int $produkId): void
    {
        $keranjang = $this->mentahProduk();
        unset($keranjang[$produkId]);
        session([self::KEY_PRODUK => $keranjang]);
    }

    /** Ubah jumlah paket bundel dengan validasi status aktif & stok seluruh komponen produk. */
    public function setJumlahPaket(Paket $paket, int $qty): array
    {
        $keranjangPaket = $this->mentahPaket();

        if ($qty <= 0) {
            unset($keranjangPaket[$paket->id]);
            session([self::KEY_PAKET => $keranjangPaket]);

            return ['ok' => true, 'pesan' => "{$paket->nama} dihapus dari keranjang."];
        }

        $paket->loadMissing('items.produk');
        if (! $paket->aktif || $paket->items->isEmpty()) {
            return ['ok' => false, 'pesan' => 'Paket ini sedang tidak tersedia.'];
        }

        $keranjangPaket[$paket->id] = $qty;
        if ($pesan = $this->cekStokGabungan($this->mentahProduk(), $keranjangPaket)) {
            return ['ok' => false, 'pesan' => $pesan];
        }

        session([self::KEY_PAKET => $keranjangPaket]);

        return ['ok' => true, 'pesan' => "{$paket->nama} ditambahkan ke keranjang."];
    }

    public function tambahPaket(Paket $paket, int $delta = 1): array
    {
        $saatIni = (int) ($this->mentahPaket()[$paket->id] ?? 0);

        return $this->setJumlahPaket($paket, $saatIni + $delta);
    }

    public function hapusPaket(int $paketId): void
    {
        $keranjangPaket = $this->mentahPaket();
        unset($keranjangPaket[$paketId]);
        session([self::KEY_PAKET => $keranjangPaket]);
    }

    public function kosongkan(): void
    {
        session()->forget([self::KEY_PRODUK, self::KEY_PAKET]);
    }

    /** Hitung total kebutuhan stok per produk_id dari item satuan + isi paket. */
    private function cekStokGabungan(array $produkQty, array $paketQty): ?string
    {
        $kebutuhan = [];

        foreach ($produkQty as $id => $q) {
            if ($q > 0) {
                $kebutuhan[(int) $id] = ($kebutuhan[(int) $id] ?? 0) + (int) $q;
            }
        }

        if ($paketQty !== []) {
            $pakets = Paket::with('items')->whereIn('id', array_keys($paketQty))->get()->keyBy('id');
            foreach ($paketQty as $pid => $q) {
                $paket = $pakets->get((int) $pid);
                if (! $paket || $q <= 0) {
                    continue;
                }
                foreach ($paket->items as $item) {
                    $kebutuhan[$item->produk_id] = ($kebutuhan[$item->produk_id] ?? 0) + ($item->qty * (int) $q);
                }
            }
        }

        if ($kebutuhan === []) {
            return null;
        }

        $produkMap = Produk::whereIn('id', array_keys($kebutuhan))->get()->keyBy('id');

        foreach ($kebutuhan as $id => $butuh) {
            $p = $produkMap->get($id);
            if (! $p) {
                return 'Produk tidak ditemukan.';
            }
            if ($p->stok !== null && $p->stok <= 0) {
                return "Stok {$p->nama_lengkap} sedang habis (BR-01).";
            }
            if ($p->stok !== null && $butuh > $p->stok) {
                return "Stok {$p->nama_lengkap} hanya tersisa {$p->stok} pcs (BR-02).";
            }
        }

        return null;
    }

    /** Hitung rincian keranjang (produk satuan + paket bundel). */
    public function ringkasan(): array
    {
        $mentahProduk = $this->mentahProduk();
        $mentahPaket = $this->mentahPaket();

        $items = $this->muatProduk($mentahProduk);
        $pakets = $this->muatPaket($mentahPaket);

        $subtotalProduk = (int) $items->sum('subtotal');
        $subtotalPaketNormal = (int) $pakets->sum('subtotal_normal');
        $nominalDiskon = (int) $pakets->sum('nominal_diskon');

        $subtotal = $subtotalProduk + $subtotalPaketNormal;
        $total = max(0, $subtotal - $nominalDiskon);
        $totalQty = (int) $items->sum('qty') + (int) $pakets->sum('qty');
        $jumlahItemPaket = (int) $pakets->sum('qty');
        // Sama dengan rumus yang dipakai PesananController saat checkout,
        // supaya total di keranjang identik dengan total pesanan.
        $persenDiskon = $subtotal > 0 ? round(($nominalDiskon / $subtotal) * 100, 2) : 0.0;

        return [
            'items' => $items,
            'pakets' => $pakets,
            'total_qty' => $totalQty,
            'jumlah_item_paket' => $jumlahItemPaket,
            'persen_diskon' => $persenDiskon,
            'subtotal_produk' => $subtotalProduk,
            'subtotal_paket' => $subtotalPaketNormal,
            'subtotal' => $subtotal,
            'nominal_diskon' => $nominalDiskon,
            'total' => $total,
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function muatProduk(array $mentah): Collection
    {
        if ($mentah === []) {
            return collect();
        }

        $produkMap = Produk::with(['seri', 'jenis', 'motif'])
            ->whereIn('id', array_keys($mentah))
            ->get()
            ->keyBy('id');

        $items = collect();
        $berubah = false;

        foreach ($mentah as $id => $qty) {
            $produk = $produkMap->get((int) $id);
            $qty = (int) $qty;

            if (! $produk || $qty <= 0) {
                unset($mentah[$id]);
                $berubah = true;
                continue;
            }

            $items->push([
                'produk' => $produk,
                'qty' => $qty,
                'harga_satuan' => $produk->harga,
                'subtotal' => $produk->harga * $qty,
            ]);
        }

        if ($berubah) {
            session([self::KEY_PRODUK => $mentah]);
        }

        return $items->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function muatPaket(array $mentah): Collection
    {
        if ($mentah === []) {
            return collect();
        }

        $paketMap = Paket::with('items.produk')
            ->whereIn('id', array_keys($mentah))
            ->get()
            ->keyBy('id');

        $pakets = collect();
        $berubah = false;

        foreach ($mentah as $id => $qty) {
            $paket = $paketMap->get((int) $id);
            $qty = (int) $qty;

            if (! $paket || ! $paket->aktif || $paket->items->isEmpty() || $qty <= 0) {
                unset($mentah[$id]);
                $berubah = true;
                continue;
            }

            $hargaNormal = $paket->harga_normal;
            $hargaJual = $paket->harga_jual;
            $diskonPerPaket = $paket->nominal_diskon;

            $pakets->push([
                'paket' => $paket,
                'qty' => $qty,
                'harga_normal' => $hargaNormal,
                'harga_jual' => $hargaJual,
                'subtotal_normal' => $hargaNormal * $qty,
                'nominal_diskon' => $diskonPerPaket * $qty,
                'subtotal' => $hargaJual * $qty,
            ]);
        }

        if ($berubah) {
            session([self::KEY_PAKET => $mentah]);
        }

        return $pakets->values();
    }

    /** Format JSON untuk sinkronisasi navbar & sticky bar tanpa reload. */
    public function payloadJson(): array
    {
        $r = $this->ringkasan();

        $daftar = [];
        foreach ($r['pakets'] as $pk) {
            $daftar[] = [
                'tipe' => 'paket',
                'slug' => $pk['paket']->slug,
                'nama' => $pk['paket']->nama,
                'qty' => $pk['qty'],
                'harga' => $pk['harga_jual'],
            ];
        }
        foreach ($r['items'] as $it) {
            $daftar[] = [
                'tipe' => 'produk',
                'slug' => $it['produk']->slug,
                'nama' => $it['produk']->nama_lengkap,
                'qty' => $it['qty'],
                'harga' => $it['harga_satuan'],
            ];
        }

        return [
            'total_qty' => $r['total_qty'],
            'jumlah_paket' => $r['jumlah_item_paket'],
            'persen_diskon' => $r['persen_diskon'],
            'subtotal' => $r['subtotal'],
            'nominal_diskon' => $r['nominal_diskon'],
            'total' => $r['total'],
            'daftar' => $daftar,
        ];
    }
}
