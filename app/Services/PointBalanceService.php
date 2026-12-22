<?php

namespace App\Services;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PointBalanceService
{
    /**
     * @return array{
     *     saldoPoin: int,
     *     jumlahTransaksi: int,
     *     diperbarui: Carbon,
     *     ringkasan: array{poinMasuk: int, koreksi: int, aktivitasTerverifikasi: int},
     *     grafikMingguan: Collection<int, array{label: string, tanggal: string, poin: int}>,
     *     transaksiTerbaru: EloquentCollection<int, TransaksiPoin>,
     *     aturanAktif: EloquentCollection<int, AturanReward>,
     *     bulanIni: string
     * }
     */
    public function dashboard(Pengguna $pengguna): array
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();
        $transaksiPengguna = TransaksiPoin::query()->where('id_pengguna', $pengguna->getKey());
        // Rumus saldo yang sama dengan halaman Profil (PBI-2) dan Riwayat Poin (PBI-18).
        $saldoPoin = TransaksiPoin::saldo($pengguna->getKey());
        $jumlahTransaksi = (int) (clone $transaksiPengguna)->count();
        $transaksiBulanIni = (clone $transaksiPengguna)
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
        $poinMasukBulanIni = (int) (clone $transaksiBulanIni)
            ->where('jenis', 'Perolehan')
            ->sum('jumlah_poin');
        $koreksiBulanIni = (int) (clone $transaksiBulanIni)
            ->where('jenis', '!=', 'Perolehan')
            ->selectRaw('COALESCE(SUM(ABS(jumlah_poin)), 0) AS total')
            ->value('total');

        $aktivitasTerverifikasiBulanIni = AktivitasPemilahan::query()
            ->where('id_pengguna', $pengguna->getKey())
            ->where('status_verifikasi', AktivitasPemilahan::TERVERIFIKASI)
            ->whereBetween('tanggal_waktu', [$awalBulan, $akhirBulan])
            ->count();

        $awalMinggu = now()->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        $poinMingguan = (clone $transaksiPengguna)
            ->where('jenis', 'Perolehan')
            ->where('tanggal', '>=', $awalMinggu)
            ->orderBy('tanggal')
            ->get(['tanggal', 'jumlah_poin'])
            ->groupBy(fn (TransaksiPoin $transaksi): string => $transaksi->tanggal
                ->copy()->startOfWeek(Carbon::MONDAY)->toDateString());

        $grafikMingguan = collect(range(0, 7))->map(function (int $offset) use ($awalMinggu, $poinMingguan): array {
            $mulaiMinggu = $awalMinggu->copy()->addWeeks($offset);

            return [
                'label' => $mulaiMinggu->format('d/m'),
                'tanggal' => $mulaiMinggu->toDateString(),
                'poin' => (int) $poinMingguan->get($mulaiMinggu->toDateString(), collect())->sum('jumlah_poin'),
            ];
        });

        return [
            'saldoPoin' => $saldoPoin,
            'jumlahTransaksi' => $jumlahTransaksi,
            'diperbarui' => now(),
            'ringkasan' => [
                'poinMasuk' => $poinMasukBulanIni,
                'koreksi' => $koreksiBulanIni,
                'aktivitasTerverifikasi' => $aktivitasTerverifikasiBulanIni,
            ],
            'grafikMingguan' => $grafikMingguan,
            'transaksiTerbaru' => (clone $transaksiPengguna)
                ->with(['aktivitas.kategori', 'aturan'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id_transaksi')
                ->limit(4)
                ->get(),
            'aturanAktif' => AturanReward::query()
                ->with('kategori')
                ->where('status', 'aktif')
                ->where('jenis_aturan', 'Penambahan')
                ->where(function ($query): void {
                    $query->whereNull('berlaku_mulai')->orWhereDate('berlaku_mulai', '<=', today());
                })
                ->orderBy('jenis_aturan')
                ->orderBy('nama_aturan')
                ->get(),
            'bulanIni' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ][(int) now()->format('n')].' '.now()->format('Y'),
        ];
    }
}
