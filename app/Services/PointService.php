<?php

namespace App\Services;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\TransaksiPoin;
use Illuminate\Database\Eloquent\Builder;

/**
 * Menghitung dan mencatat poin saat aktivitas menjadi Terverifikasi (PBI-13), memakai aturan reward PBI-16.
 *
 * Aturan yang dipakai:
 *  - status aktif, jenis Penambahan, dan berlaku_mulai sudah tiba;
 *  - aturan khusus kategori aktivitas didahulukan; bila tidak ada, aturan lintas kategori (id_kategori kosong);
 *  - bila ada beberapa yang cocok, ambil yang berlaku paling baru.
 * Poin = nilai × jumlah (satuan "flat" = nilai saja), dibatasi batas_per_hari untuk aturan itu per pengguna per hari.
 * Transaksi dicatat sebagai jenis "Perolehan" beserta id_aturan, sama dengan yang dibaca PBI-2, PBI-17, dan PBI-18.
 */
class PointService
{
    public const JENIS_PEROLEHAN = TransaksiPoin::PEROLEHAN;

    /** Hitung & catat poin; mengembalikan jumlah poin yang diberikan (0 bila tak ada aturan yang berlaku). */
    public function berikanPoin(AktivitasPemilahan $aktivitas): int
    {
        $aturan = $this->aturanBerlaku($aktivitas);
        $poin = $aturan ? $this->hitung($aturan, $aktivitas) : 0;

        if ($poin > 0) {
            TransaksiPoin::create([
                'id_pengguna' => $aktivitas->id_pengguna,
                'id_aktivitas' => $aktivitas->id_aktivitas,
                'id_aturan' => $aturan->id_aturan,
                'tanggal' => now(),
                'jenis' => self::JENIS_PEROLEHAN,
                'jumlah_poin' => $poin,
                'keterangan' => 'Poin aktivitas pemilahan #'.$aktivitas->id_aktivitas.' ('.$aturan->kode_aturan.')',
            ]);
        }

        $aktivitas->update(['poin_diperoleh' => $poin]);

        return $poin;
    }

    /** Aturan Penambahan aktif yang sudah berlaku untuk kategori aktivitas (atau lintas kategori). */
    public function aturanBerlaku(AktivitasPemilahan $aktivitas): ?AturanReward
    {
        if ($aktivitas->id_kategori === null) {
            return null;
        }

        return AturanReward::query()
            ->where('status', 'aktif')
            ->where('jenis_aturan', 'Penambahan')
            ->where(fn (Builder $q) => $q->whereNull('berlaku_mulai')->orWhereDate('berlaku_mulai', '<=', now()->toDateString()))
            ->where(fn (Builder $q) => $q->where('id_kategori', $aktivitas->id_kategori)->orWhereNull('id_kategori'))
            ->orderByRaw('CASE WHEN id_kategori IS NULL THEN 1 ELSE 0 END') // aturan khusus kategori dulu
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id_aturan')
            ->first();
    }

    private function hitung(AturanReward $aturan, AktivitasPemilahan $aktivitas): int
    {
        $nilai = max(0, (int) $aturan->poin_per_satuan);
        $poin = $aturan->satuan === 'flat'
            ? $nilai
            : (int) round($nilai * (float) ($aktivitas->jumlah ?? 1));

        if ($aturan->batas_per_hari !== null) {
            $sudahHariIni = (int) TransaksiPoin::where('id_pengguna', $aktivitas->id_pengguna)
                ->where('id_aturan', $aturan->id_aturan)
                ->where('jenis', self::JENIS_PEROLEHAN)
                ->whereDate('tanggal', now()->toDateString())
                ->sum('jumlah_poin');

            $poin = min($poin, max(0, (int) $aturan->batas_per_hari - $sudahHariIni));
        }

        return $poin;
    }
}
