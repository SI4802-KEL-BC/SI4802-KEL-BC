<?php

namespace App\Services;

use App\Models\AktivitasPemilahan;
use App\Models\LokasiTempatSampah;
use App\Models\Pengguna;
use App\Models\SesiPembuangan;
use App\Models\VerifikasiSampah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * PBI-13: menerima foto sampah untuk sesi pembuangan Aktif, dipakai bersama oleh
 *  - kamera tong        : POST /api/perangkat/foto (token perangkat, mencari sesi lewat kode tong), dan
 *  - pengguna yang login : POST /pindai/foto (kamera HP/laptop atau upload, mencari sesi milik pengguna).
 *
 * Alurnya sama: kunci baris sesi (lockForUpdate) agar satu sesi hanya menghasilkan satu aktivitas,
 * simpan foto, catat aktivitas Menunggu Validasi, tandai sesi Selesai, lalu verifikasi otomatis tahap 1.
 *
 * Hasil berupa array: ok, pesan, aktivitas (bila ok), verifikasi (bila ok).
 */
class TerimaFotoSesi
{
    public const PESAN_DITERIMA = 'Foto diterima, verifikasi tahap 1 selesai';

    public const PESAN_KEDALUWARSA = 'Sesi pembuangan telah kedaluwarsa';

    public const PESAN_SESI_TIDAK_AKTIF = 'Sesi sudah tidak aktif';

    public function __construct(private readonly VerifikasiTahap1 $tahap1) {}

    /** Kamera tong: foto untuk sesi aktif di tong dengan kode perangkat ini. */
    public function untukTong(string $kodePerangkat, UploadedFile $foto): array
    {
        $lokasi = LokasiTempatSampah::where('kode_perangkat', $kodePerangkat)->where('status', 'aktif')->first();

        if (! $lokasi) {
            return $this->gagal('Perangkat tidak terdaftar');
        }

        $sesi = $this->sesiBerlaku()->where('id_lokasi', $lokasi->id_lokasi)->latest('waktu_scan')->first();

        if (! $sesi) {
            return $this->gagal($this->tandaiKedaluwarsa(SesiPembuangan::where('id_lokasi', $lokasi->id_lokasi))
                ? self::PESAN_KEDALUWARSA
                : 'Tidak ada sesi aktif di tong ini. Pindai QR tong terlebih dahulu');
        }

        return $this->simpan($sesi, $foto);
    }

    /** Pengguna yang login: foto untuk sesi aktif miliknya sendiri (hasil memindai QR tong). */
    public function untukPengguna(Pengguna $pengguna, UploadedFile $foto): array
    {
        $sesi = $this->sesiBerlaku()
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->whereHas('lokasi', fn ($q) => $q->where('status', 'aktif'))
            ->latest('waktu_scan')
            ->first();

        if (! $sesi) {
            return $this->gagal($this->tandaiKedaluwarsa(SesiPembuangan::where('id_pengguna', $pengguna->id_pengguna))
                ? self::PESAN_KEDALUWARSA.'. Pindai QR tong lagi untuk memulai sesi baru.'
                : 'Pindai QR tong dulu sebelum mengirim foto.');
        }

        return $this->simpan($sesi, $foto);
    }

    private function sesiBerlaku()
    {
        return SesiPembuangan::where('status_sesi', SesiPembuangan::AKTIF)->where('kedaluwarsa_pada', '>', now());
    }

    /** Sesi Aktif yang sudah lewat batas waktu ditandai Kedaluwarsa (tanpa aktivitas). True bila ada. */
    private function tandaiKedaluwarsa($query): bool
    {
        $lewat = $query->where('status_sesi', SesiPembuangan::AKTIF)->where('kedaluwarsa_pada', '<=', now())->get();
        $lewat->each->kedaluwarsakan();

        return $lewat->isNotEmpty();
    }

    private function simpan(SesiPembuangan $sesi, UploadedFile $foto): array
    {
        $hasil = DB::transaction(function () use ($sesi, $foto) {
            // Cek ulang dengan kunci baris agar dua foto bersamaan tidak membuat dua aktivitas untuk satu sesi.
            $terkunci = SesiPembuangan::whereKey($sesi->id_sesi)->lockForUpdate()->first();
            if (! $terkunci || $terkunci->status_sesi !== SesiPembuangan::AKTIF) {
                return null;
            }

            $aktivitas = AktivitasPemilahan::simpan([
                'id_pengguna' => $terkunci->id_pengguna,
                'id_lokasi' => $terkunci->id_lokasi,
                'id_sesi' => $terkunci->id_sesi,
                'foto_bukti' => $foto->store('bukti', 'public'),
            ]);

            $terkunci->selesaikan();

            // Verifikasi otomatis tahap 1 (Valid / Tidak Valid / Ragu).
            $verifikasi = $this->tahap1->proses($aktivitas);

            return [$aktivitas->refresh(), $verifikasi];
        });

        if (! $hasil) {
            return $this->gagal(self::PESAN_SESI_TIDAK_AKTIF);
        }

        /** @var array{0: AktivitasPemilahan, 1: VerifikasiSampah} $hasil */
        return ['ok' => true, 'pesan' => self::PESAN_DITERIMA, 'aktivitas' => $hasil[0], 'verifikasi' => $hasil[1]];
    }

    private function gagal(string $pesan): array
    {
        return ['ok' => false, 'pesan' => $pesan, 'aktivitas' => null, 'verifikasi' => null];
    }
}
