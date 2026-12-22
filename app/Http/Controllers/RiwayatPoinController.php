<?php

namespace App\Http\Controllers;

use App\Models\TransaksiPoin;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatPoinController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'jenis' => ['nullable', 'string', 'max:20'],
        ]);
        $penggunaId = $request->user()->getAuthIdentifier();
        $transaksiPengguna = TransaksiPoin::query()->where('id_pengguna', $penggunaId);

        $transaksi = (clone $transaksiPengguna)
            ->with('aturan')
            ->when($filter['dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '>=', $tanggal))
            ->when($filter['sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '<=', $tanggal))
            ->when($filter['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis', $jenis))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(10)
            ->withQueryString();

        $poinDiperoleh = (int) (clone $transaksiPengguna)->where('jenis', TransaksiPoin::PEROLEHAN)->sum('jumlah_poin');
        // Transaksi keluar bisa tersimpan positif atau negatif (PBI-17 memakai negatif): pakai nilai mutlaknya.
        $poinDigunakan = (int) (clone $transaksiPengguna)->where('jenis', '!=', TransaksiPoin::PEROLEHAN)
            ->selectRaw('COALESCE(SUM(ABS(jumlah_poin)), 0) AS total')
            ->value('total');

        return view('poin.riwayat', [
            'transaksi' => $transaksi,
            'filter' => $filter,
            'jenisTransaksi' => (clone $transaksiPengguna)->select('jenis')->distinct()->orderBy('jenis')->pluck('jenis'),
            'saldoPoin' => TransaksiPoin::saldo((int) $penggunaId),
            'ringkasan' => [
                'saldo' => $poinDiperoleh - $poinDigunakan,
                'diperoleh' => $poinDiperoleh,
                'digunakan' => $poinDigunakan,
            ],
        ]);
    }
}
