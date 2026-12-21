<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FotoRequest;
use App\Services\TerimaFotoSesi;
use Illuminate\Http\JsonResponse;

/**
 * API untuk kamera/perangkat di tong sampah. Pengguna memindai QR tong (halaman /pindai) sehingga sesi
 * Aktif sudah ada atas namanya; perangkat hanya mengirim foto untuk sesi aktif di tongnya sendiri.
 * Logikanya dipakai bersama dengan unggahan pengguna (POST /pindai/foto) lewat TerimaFotoSesi.
 */
class PerangkatController extends Controller
{
    public function __construct(private readonly TerimaFotoSesi $terimaFoto) {}

    /** POST /api/perangkat/foto — simpan aktivitas Menunggu Validasi, sesi Selesai, lalu verifikasi tahap 1. */
    public function foto(FotoRequest $request): JsonResponse
    {
        $hasil = $this->terimaFoto->untukTong($request->validated('kode_perangkat'), $request->file('foto'));

        if (! $hasil['ok']) {
            return response()->json(['message' => $hasil['pesan']], 422);
        }

        return response()->json([
            'message' => $hasil['pesan'],
            'data' => [
                'id_aktivitas' => $hasil['aktivitas']->id_aktivitas,
                'status_verifikasi' => $hasil['aktivitas']->status_verifikasi,
                'hasil_tahap_1' => $hasil['verifikasi']->hasil,
            ],
        ], 201);
    }
}
