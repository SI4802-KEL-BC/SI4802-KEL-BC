<?php

namespace App\Services;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Facade;

/**
 * Pengganti kamera tong selama alat fisiknya belum ada (hanya untuk non-production).
 *
 * Foto dikirim ke endpoint yang SAMA dengan alat asli, POST /api/perangkat/foto, lengkap dengan header
 * X-Device-Token dari config('pilahku.device_tokens'). Permintaan dijalankan sebagai sub-request di dalam proses
 * ini, jadi tetap melewati middleware device.token, FotoRequest, dan PerangkatController::foto. Tidak memakai HTTP
 * ke server sendiri karena `php artisan serve` hanya punya satu worker dan akan macet menunggu dirinya sendiri.
 */
class SimulatorKameraTong
{
    /** Token perangkat pertama di config; null bila PILAHKU_DEVICE_TOKENS kosong. */
    public function token(): ?string
    {
        $token = config('pilahku.device_tokens')[0] ?? null;

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * Kirim foto seperti kamera tong.
     *
     * @return array{status: int, json: array<string, mixed>}
     */
    public function kirim(string $kodePerangkat, UploadedFile $foto): array
    {
        $sub = Request::create(
            route('perangkat.foto', [], false),
            'POST',
            ['kode_perangkat' => $kodePerangkat],
            [],
            ['foto' => $foto],
            [
                'HTTP_X_DEVICE_TOKEN' => (string) $this->token(),
                'HTTP_ACCEPT' => 'application/json',
            ],
        );

        $asli = app()->bound('request') ? app('request') : null;

        try {
            $respons = app(HttpKernel::class)->handle($sub);
        } finally {
            // Kembalikan request asli supaya session, auth, dan redirect halaman simulator tidak terpengaruh.
            if ($asli) {
                app()->instance('request', $asli);
                Facade::clearResolvedInstance('request');
            }
        }

        $isi = json_decode((string) $respons->getContent(), true);

        return [
            'status' => $respons->getStatusCode(),
            'json' => is_array($isi) ? $isi : ['message' => mb_substr((string) $respons->getContent(), 0, 300)],
        ];
    }
}
