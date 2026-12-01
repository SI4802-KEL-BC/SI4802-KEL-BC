<?php

namespace App\Http\Controllers;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class PetaController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = KategoriSampah::query()
            ->where('status', 'aktif')
            ->orderBy('nama_kategori')
            ->get(['id_kategori', 'nama_kategori', 'warna_label']);

        $selectedCategory = $request->integer('kategori');
        if (! $kategori->contains('id_kategori', $selectedCategory)) {
            $selectedCategory = null;
        }

        return view('lokasi.index', [
            'kategori' => $kategori,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $query = LokasiTempatSampah::query()
            ->aktif()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with(['kategori' => fn ($kategori) => $kategori
                ->where('kategori_sampah.status', 'aktif')
                ->orderBy('kategori_sampah.nama_kategori')]);

        $categoryId = $request->integer('kategori');
        if ($categoryId > 0 && KategoriSampah::query()->whereKey($categoryId)->where('status', 'aktif')->exists()) {
            $query->whereHas('kategori', fn ($kategori) => $kategori
                ->where('kategori_sampah.id_kategori', $categoryId)
                ->where('kategori_sampah.status', 'aktif'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($lokasi) use ($search) {
                $lokasi->where('nama_lokasi', 'like', '%'.$search.'%')
                    ->orWhere('kode_titik', 'like', '%'.$search.'%');
            });
        }

        $data = $query->orderBy('kode_titik')->get()->map(function (LokasiTempatSampah $lokasi) {
            return [
                'id' => $lokasi->id_lokasi,
                'kode' => $lokasi->kode_titik,
                'nama' => $lokasi->nama_lokasi,
                'area' => $lokasi->area,
                'lat' => $lokasi->latitude,
                'lng' => $lokasi->longitude,
                'kategori' => $lokasi->kategori->map(fn (KategoriSampah $kategori) => [
                    'id' => $kategori->id_kategori,
                    'nama' => $kategori->nama_kategori,
                    'warna' => $kategori->warna_label,
                ])->values(),
                'detail_url' => Route::has('peta.show') ? route('peta.show', $lokasi->id_lokasi) : null,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }
}
