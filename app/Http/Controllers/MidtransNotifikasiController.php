<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Support\StatusPembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotifikasiController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->all();

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $wajib) {
            if (! isset($data[$wajib]) || ! is_scalar($data[$wajib])) {
                return response()->json(['message' => 'data tidak lengkap'], 400);
            }
        }

        if (! StatusPembayaran::signatureValid($data, (string) config('midtrans.signature_key'))) {
            Log::warning('Notifikasi Midtrans ditolak: signature tidak valid.', [
                'order_id' => $data['order_id'] ?? null,
            ]);

            return response()->json(['message' => 'signature tidak valid'], 403);
        }

        $pesanan = Pesanan::where('nomor_pesanan', $data['order_id'])->first();

        // Tombol "test notification" di dashboard memakai order_id palsu.
        if (! $pesanan) {
            Log::info('Notifikasi Midtrans untuk pesanan yang tidak ditemukan.', [
                'order_id' => $data['order_id'],
            ]);

            return response()->json(['message' => 'pesanan tidak ditemukan']);
        }

        if ((int) round((float) $data['gross_amount']) !== (int) $pesanan->total) {
            Log::warning('Notifikasi Midtrans ditolak: nominal tidak cocok.', [
                'order_id' => $data['order_id'],
                'gross_amount' => $data['gross_amount'],
                'total' => $pesanan->total,
            ]);

            return response()->json(['message' => 'nominal tidak cocok'], 422);
        }

        $pesanan->terapkanStatusMidtrans($data);

        return response()->json(['message' => 'ok']);
    }
}
