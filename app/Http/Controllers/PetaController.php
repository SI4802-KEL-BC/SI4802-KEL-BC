<?php

namespace App\Http\Controllers;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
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

    public function show(int $lokasi): View|Response
    {
        $titik = LokasiTempatSampah::query()
            ->aktif()
            ->with(['kategori' => fn ($query) => $query
                ->where('kategori_sampah.status', 'aktif')
                ->orderBy('kategori_sampah.nama_kategori')])
            ->find($lokasi);

        if (! $titik) {
            return response()->view('lokasi.tidak-tersedia', [], 404);
        }

        $semuaKategoriAktif = KategoriSampah::query()
            ->where('status', 'aktif')
            ->orderBy('nama_kategori')
            ->get();

        $diterimaIds = $titik->kategori->pluck('id_kategori')->all();
        $jenisPerKategori = $this->kelompokkanJenisSampah($titik->kategori);

        $kategoriDiterima = $titik->kategori->map(function (KategoriSampah $kategori) use ($jenisPerKategori): array {
            return [
                'kategori' => $kategori,
                'jenis' => $jenisPerKategori->get($kategori->id_kategori, collect()),
            ];
        });

        $kategoriTidakDiterima = $semuaKategoriAktif
            ->reject(fn (KategoriSampah $kategori) => in_array($kategori->id_kategori, $diterimaIds, true))
            ->values();

        $fasilitas = collect(preg_split('/[,;\n]+/', (string) ($titik->fasilitas ?? '')))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values();

        return view('lokasi.show', [
            'lokasi' => $titik,
            'kategoriDiterima' => $kategoriDiterima,
            'kategoriTidakDiterima' => $kategoriTidakDiterima,
            'fasilitas' => $fasilitas,
        ]);
    }

    /**
     * Mengambil daftar jenis sampah yang diterima per kategori:
     * memakai tabel `jenis_sampah` bila tersedia, atau daftar contoh pada kolom `karakteristik`.
     *
     * @param  Collection<int, KategoriSampah>  $kategoris
     * @return Collection<int, Collection<int, string>>
     */
    private function kelompokkanJenisSampah(Collection $kategoris): Collection
    {
        if ($kategoris->isEmpty()) {
            return collect();
        }

        if (Schema::hasTable('jenis_sampah')) {
            $dariTabel = DB::table('jenis_sampah')
                ->whereIn('id_kategori', $kategoris->pluck('id_kategori'))
                ->where('diterima', true)
                ->orderBy('nama_jenis')
                ->get(['id_kategori', 'nama_jenis'])
                ->groupBy('id_kategori')
                ->map(fn (Collection $rows) => $rows->pluck('nama_jenis')->values());

            if ($dariTabel->isNotEmpty()) {
                return $dariTabel;
            }
        }

        return $kategoris->mapWithKeys(function (KategoriSampah $kategori): array {
            $items = collect(preg_split('/[,;\n]+/', (string) ($kategori->karakteristik ?? '')))
                ->map(fn (string $item) => trim($item))
                ->filter()
                ->values();

            return [$kategori->id_kategori => $items];
        });
    }
}
