<?php

namespace App\Http\Controllers;

use App\Models\KategoriSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KategoriController extends Controller
{
    public function index()
    {
        $kategoris = KategoriSampah::with('jenisSampah')->orderBy('nama_kategori')->get();

        return view('kategori', compact('kategoris'));
    }

    public function store(Request $request)
    {
        $data = $this->rules($request);
        $jenisSampah = $this->extractJenisSampah($data['jenis_sampah'] ?? '');
        unset($data['jenis_sampah']);
        $data['status'] = 'aktif';

        DB::transaction(function () use ($data, $jenisSampah): void {
            $kategori = KategoriSampah::create($data);
            $this->syncJenisSampah($kategori, $jenisSampah);
        });

        return back()->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriSampah $kategori)
    {
        $data = $this->rules($request, $kategori);
        $jenisSampah = array_key_exists('jenis_sampah', $data)
            ? $this->extractJenisSampah($data['jenis_sampah'] ?? '')
            : null;
        unset($data['jenis_sampah']);

        // Status dikelola lewat aksi aktif/nonaktif agar edit data tidak mengubahnya.
        DB::transaction(function () use ($kategori, $data, $jenisSampah): void {
            $kategori->update($data);

            if ($jenisSampah !== null) {
                $this->syncJenisSampah($kategori, $jenisSampah);
            }
        });

        return back()->with('status', 'Kategori berhasil diperbarui.');
    }

    public function toggle(KategoriSampah $kategori)
    {
        $kategori->update(['status' => $kategori->status === 'aktif' ? 'nonaktif' : 'aktif']);

        return back()->with('status', 'Status kategori berhasil diperbarui.');
    }

    private function rules(Request $request, ?KategoriSampah $k = null): array
    {
        // TC-KAT-03 & TC-KAT-06: nama dan kode wajib diisi dan tidak boleh duplikat.
        return $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', Rule::unique('kategori_sampah', 'nama_kategori')->ignore($k?->id_kategori, 'id_kategori')],
            'kode' => ['required', 'string', 'max:10', Rule::unique('kategori_sampah', 'kode')->ignore($k?->id_kategori, 'id_kategori')],
            'warna_label' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'karakteristik' => ['nullable', 'string'],
            'jenis_sampah' => ['nullable', 'string', 'max:5000'],
            'cara_penanganan' => ['nullable', 'string'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan',
            'kode.required' => 'Kode kategori wajib diisi',
            'kode.unique' => 'Kode kategori sudah digunakan',
        ]);
    }

    /**
     * @return list<string>
     */
    private function extractJenisSampah(string $input): array
    {
        $jenis = preg_split('/[,;\r\n]+/u', $input) ?: [];
        $unique = [];

        foreach ($jenis as $nama) {
            $nama = trim($nama);

            if ($nama === '') {
                continue;
            }

            if (mb_strlen($nama) > 100) {
                throw ValidationException::withMessages([
                    'jenis_sampah' => 'Nama setiap jenis sampah maksimal 100 karakter.',
                ]);
            }

            $unique[mb_strtolower($nama)] = $nama;
        }

        return array_values($unique);
    }

    /**
     * @param  list<string>  $jenisSampah
     */
    private function syncJenisSampah(KategoriSampah $kategori, array $jenisSampah): void
    {
        foreach ($jenisSampah as $nama) {
            $kategori->jenisSampah()->firstOrCreate(
                ['nama_jenis' => $nama],
                ['diterima' => true],
            );
        }

        if ($jenisSampah === []) {
            $kategori->jenisSampah()->delete();

            return;
        }

        $kategori->jenisSampah()->whereNotIn('nama_jenis', $jenisSampah)->delete();
    }
}
