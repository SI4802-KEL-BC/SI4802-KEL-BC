<?php

namespace App\Console\Commands;

use App\Services\SimulatorKameraTong;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

/**
 * PBI-13: kirim foto dari terminal seolah-olah kamera tong (pengganti alat fisik untuk pengujian).
 * Contoh: php artisan perangkat:kirim-foto DUSK-0001 storage/app/contoh/botol.jpg
 */
class KirimFotoPerangkat extends Command
{
    protected $signature = 'perangkat:kirim-foto
                            {kode : kode_perangkat tong sampah}
                            {path_foto : path file foto JPG/PNG (absolut atau relatif dari folder proyek)}';

    protected $description = 'Kirim foto ke POST /api/perangkat/foto seperti kamera tong (hanya selain production)';

    public function handle(SimulatorKameraTong $kamera): int
    {
        if ($this->laravel->isProduction()) {
            $this->error('Perintah ini hanya untuk pengujian dan tidak bisa dijalankan di production.');

            return self::FAILURE;
        }

        if ($kamera->token() === null) {
            $this->error('Token perangkat belum diatur. Isi PILAHKU_DEVICE_TOKENS di .env.');

            return self::FAILURE;
        }

        $path = $this->cariFile((string) $this->argument('path_foto'));
        if ($path === null) {
            $this->error('File foto tidak ditemukan: '.$this->argument('path_foto'));

            return self::FAILURE;
        }

        // test=true: file lokal, bukan hasil unggahan HTTP. Validasi isi (gambar, jpg/png, maks 5 MB) tetap oleh FotoRequest.
        $foto = new UploadedFile($path, basename($path), mime_content_type($path) ?: null, null, true);
        $kode = (string) $this->argument('kode');

        $hasil = $kamera->kirim($kode, $foto);
        $berhasil = $hasil['status'] >= 200 && $hasil['status'] < 300;

        $this->line("POST /api/perangkat/foto · tong {$kode}");
        $berhasil
            ? $this->info("HTTP {$hasil['status']} · ".($hasil['json']['message'] ?? '-'))
            : $this->error("HTTP {$hasil['status']} · ".($hasil['json']['message'] ?? '-'));

        foreach (collect($hasil['json']['errors'] ?? [])->flatten() as $pesan) {
            $this->line("  - {$pesan}");
        }

        if (isset($hasil['json']['data'])) {
            $this->table(['Kolom', 'Nilai'], collect($hasil['json']['data'])->map(fn ($nilai, $kolom) => [$kolom, (string) $nilai])->values()->all());
        }

        return $berhasil ? self::SUCCESS : self::FAILURE;
    }

    private function cariFile(string $path): ?string
    {
        foreach ([$path, base_path($path)] as $kandidat) {
            if (is_file($kandidat) && is_readable($kandidat)) {
                return realpath($kandidat) ?: $kandidat;
            }
        }

        return null;
    }
}
