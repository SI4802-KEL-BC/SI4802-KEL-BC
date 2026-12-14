<?php

namespace App\Services;

/**
 * Identifikasi gambar sampah (tahap 1).
 * HttpVerifikasiOtomatisService memanggil ml-service (YOLO) bila PILAHKU_AI_DRIVER=http;
 * selain itu (dan di test) dipakai MockVerifikasiOtomatisService.
 */
interface VerifikasiOtomatisService
{
    /**
     * @param  string  $fotoPath  path foto pada disk "public", atau path absolut file sementara (frame deteksi)
     * @return array{label: string, skor: float}
     */
    public function identifikasi(string $fotoPath): array;
}
