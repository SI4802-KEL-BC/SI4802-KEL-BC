<?php

namespace App\Http\Controllers;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\TransaksiPoin;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PoinController extends Controller
{
    public function index(): View
    {
        $pengguna = request()->user();
        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();
        $transaksiPengguna = TransaksiPoin::query()->where('id_pengguna', $pengguna->getKey());
        $saldoPoin = (int) (clone $transaksiPengguna)->sum('jumlah_poin');
        $transaksiBulanIni = (clone $transaksiPengguna)
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
        $poinMasukBulanIni = (int) (clone $transaksiBulanIni)
            ->where('jenis', 'Perolehan')
            ->sum('jumlah_poin');
        $koreksiBulanIni = abs((int) (clone $transaksiBulanIni)
            ->where('jenis', '!=', 'Perolehan')
            ->sum('jumlah_poin'));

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

        return view('poin.index', [
            'saldoPoin' => $saldoPoin,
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
        ]);
    }
}
