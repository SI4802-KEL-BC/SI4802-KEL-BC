<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Identifikasi gambar memakai ml-service (FastAPI + YOLO) di config('pilahku.ai.url').
 * POST /identifikasi (multipart field "foto") => {"label": string, "skor": float}.
 *
 * Bila ml-service mati, lambat, atau jawabannya tidak sah, hasilnya label "tidak_dikenal" skor 0:
 * VerifikasiTahap1 memperlakukannya sebagai Ragu sehingga aktivitas masuk antrean Admin, bukan gagal.
 */
class HttpVerifikasiOtomatisService implements VerifikasiOtomatisService
{
    public const TIDAK_DIKENAL = 'tidak_dikenal';

    public function identifikasi(string $fotoPath): array
    {
        $path = is_file($fotoPath) ? $fotoPath : Storage::disk('public')->path($fotoPath);

        try {
            $respons = Http::timeout(max(1, (int) config('pilahku.ai.timeout', 10)))
                ->acceptJson()
                ->attach('foto', (string) file_get_contents($path), basename($path))
                ->post(rtrim((string) config('pilahku.ai.url'), '/').'/identifikasi');

            $label = $respons->json('label');
            $skor = $respons->json('skor');

            if ($respons->successful() && is_string($label) && $label !== '' && is_numeric($skor)) {
                return ['label' => strtolower($label), 'skor' => max(0.0, min(1.0, (float) $skor))];
            }

            Log::warning('ml-service menjawab tidak sah', ['status' => $respons->status()]);
        } catch (Throwable $e) {
            Log::warning('ml-service tidak dapat dihubungi', ['error' => $e->getMessage()]);
        }

        return self::tidakTersedia();
    }

    /** @return array{label: string, skor: float} */
    public static function tidakTersedia(): array
    {
        return ['label' => self::TIDAK_DIKENAL, 'skor' => 0.0];
    }
}
