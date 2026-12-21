<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use App\Models\PanduanPemilahan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class PanduanPemilahanController extends Controller
{
    public function index(Request $request)
    {
        $searchKeyword = null;
        $jenisSampah = collect();

        try {
            if ($request->query->has('keyword')) {
                $validated = $request->validate([
                    'keyword' => ['required', 'string', 'max:100'],
                ], [
                    'keyword.required' => 'Masukkan nama atau kata kunci sampah terlebih dahulu.',
                    'keyword.max' => 'Kata kunci maksimal 100 karakter.',
                ]);

                $searchKeyword = trim($validated['keyword']);
                if ($searchKeyword === '') {
                    return redirect()->route('panduan.index')->withInput()->withErrors([
                        'keyword' => 'Masukkan nama atau kata kunci sampah terlebih dahulu.',
                    ]);
                }

                $pola = '%'.mb_strtolower($searchKeyword).'%';
                $jenisSampah = JenisSampah::query()
                    ->with('kategori')
                    ->where('diterima', true)
                    ->whereHas('kategori', fn ($query) => $query->where('status', 'aktif'))
                    // Cocokkan nama jenis ("botol") atau nama kategorinya ("organik").
                    ->where(fn ($query) => $query
                        ->whereRaw('LOWER(nama_jenis) LIKE ?', [$pola])
                        ->orWhereHas('kategori', fn ($kategori) => $kategori->whereRaw('LOWER(nama_kategori) LIKE ?', [$pola])))
                    ->orderBy('nama_jenis')
                    ->get();
            }

            $kategoris = KategoriSampah::query()
                ->where('status', 'aktif')
                ->orderBy('nama_kategori')
                ->get();

            try {
                $panduanByKategori = PanduanPemilahan::query()
                    ->where('status', 'aktif')
                    ->whereIn('id_kategori', $kategoris->pluck('id_kategori'))
                    ->orderBy('judul')
                    ->get()
                    ->groupBy('id_kategori');
                $panduanTableError = false;
            } catch (QueryException) {
                // Informasi PBI-4 tetap bisa ditampilkan jika tabel panduan belum dimigrasikan.
                $panduanByKategori = collect();
                $panduanTableError = true;
            }

            return view('panduan.index', compact('kategoris', 'panduanByKategori', 'panduanTableError', 'jenisSampah', 'searchKeyword'));
        } catch (QueryException) {
            return response()->view('panduan.index', [
                'kategoris' => collect(),
                'panduanByKategori' => collect(),
                'panduanTableError' => false,
                'jenisSampah' => $jenisSampah,
                'searchKeyword' => $searchKeyword,
                'databaseError' => true,
            ], 503);
        }
    }

    public function showJenis(int $id)
    {
        $jenis = JenisSampah::query()
            ->with('kategori')
            ->where('diterima', true)
            ->whereHas('kategori', fn ($query) => $query->where('status', 'aktif'))
            ->where('id_jenis', $id)
            ->firstOrFail();

        return view('panduan.jenis', compact('jenis'));
    }

    public function showKategori(string $id)
    {
        try {
            $kategori = KategoriSampah::query()
                ->where('id_kategori', $id)
                ->where('status', 'aktif')
                ->first();

            if (! $kategori) {
                return response()->view('panduan.detail', [
                    'kategori' => null,
                    'panduan' => collect(),
                    'databaseError' => false,
                ], 404);
            }

            try {
                $panduan = $kategori->panduanPemilahan()
                    ->where('status', 'aktif')
                    ->orderBy('judul')
                    ->get();
                $panduanTableError = false;
            } catch (QueryException) {
                $panduan = collect();
                $panduanTableError = true;
            }

            return view('panduan.detail', compact('kategori', 'panduan', 'panduanTableError'));
        } catch (QueryException) {
            return response()->view('panduan.detail', [
                'kategori' => null,
                'panduan' => collect(),
                'panduanTableError' => false,
                'databaseError' => true,
            ], 503);
        }
    }

    public function show(string $slug)
    {
        try {
            $panduan = PanduanPemilahan::with('kategori')
                ->where('slug', $slug)
                ->where('status', 'aktif')
                ->whereHas('kategori', fn ($query) => $query->where('status', 'aktif'))
                ->first();

            if (! $panduan) {
                return response()->view('panduan.show', [
                    'panduan' => null,
                    'databaseError' => false,
                ], 404);
            }

            return view('panduan.show', ['panduan' => $panduan, 'databaseError' => false]);
        } catch (QueryException) {
            return response()->view('panduan.show', [
                'panduan' => null,
                'databaseError' => true,
            ], 503);
        }
    }
}
