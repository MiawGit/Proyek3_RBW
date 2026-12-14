<?php

namespace App\Http\Controllers;

use App\Models\TokoPesanan;
use App\Support\StatusPembayaran;
use Illuminate\Http\Request;

class MidtransNotifikasiController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->all();

        if (! StatusPembayaran::signatureValid($data, (string) config('midtrans.signature_key'))) {
            return response()->json(['message' => 'signature tidak valid'], 403);
        }

        $pesanan = TokoPesanan::where('kode', $data['order_id'])->first();

        // Tombol "test notification" di dashboard memakai order_id palsu.
        if (! $pesanan) {
            return response()->json(['message' => 'pesanan tidak ditemukan']);
        }

        if ((int) round((float) $data['gross_amount']) !== $pesanan->total) {
            return response()->json(['message' => 'nominal tidak cocok'], 422);
        }

        $pesanan->terapkanStatus($data);

        return response()->json(['message' => 'ok']);
    }
}
