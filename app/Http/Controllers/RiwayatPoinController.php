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
            ->when($filter['dari'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '>=', $tanggal))
            ->when($filter['sampai'] ?? null, fn ($query, $tanggal) => $query->whereDate('tanggal', '<=', $tanggal))
            ->when($filter['jenis'] ?? null, fn ($query, $jenis) => $query->where('jenis', $jenis))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(10)
            ->withQueryString();

        $poinDiperoleh = (clone $transaksiPengguna)->where('jenis', 'Perolehan')->sum('jumlah_poin');
        $poinDigunakan = (clone $transaksiPengguna)->where('jenis', '!=', 'Perolehan')->sum('jumlah_poin');

        return view('poin.index', [
            'transaksi' => $transaksi,
            'filter' => $filter,
            'jenisTransaksi' => (clone $transaksiPengguna)->select('jenis')->distinct()->orderBy('jenis')->pluck('jenis'),
            'ringkasan' => [
                'saldo' => $poinDiperoleh - $poinDigunakan,
                'diperoleh' => $poinDiperoleh,
                'digunakan' => $poinDigunakan,
            ],
        ]);
    }
}
