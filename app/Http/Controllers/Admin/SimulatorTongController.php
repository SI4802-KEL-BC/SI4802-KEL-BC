<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AktivitasPemilahan;
use App\Models\LokasiTempatSampah;
use App\Models\SesiPembuangan;
use App\Services\SimulatorKameraTong;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-13 · Simulator tong (Admin, hanya non-production): menggantikan kamera tong selama alat fisiknya belum ada.
 * Alurnya sama dengan alat asli: pengguna memindai QR tong (/pindai/{kode}) → Admin memilih tong itu dan
 * mengunggah foto → foto dikirim ke POST /api/perangkat/foto dengan token perangkat dari config.
 */
class SimulatorTongController extends Controller
{
    public function __construct(private readonly SimulatorKameraTong $kamera) {}

    /** GET /admin/simulator-tong */
    public function index(): View
    {
        // Sesi Aktif yang masih berlaku per tong: foto hanya diterima untuk tong yang sudah dipindai pengguna.
        $sesiAktif = SesiPembuangan::with('pengguna')
            ->where('status_sesi', SesiPembuangan::AKTIF)
            ->where('kedaluwarsa_pada', '>', now())
            ->get()
            ->keyBy('id_lokasi');

        return view('admin.simulator-tong.index', [
            'daftarTong' => LokasiTempatSampah::with('kategoriDiterima')
                ->whereNotNull('kode_perangkat')
                ->orderBy('kode_perangkat')
                ->get(),
            'sesiAktif' => $sesiAktif,
            'adaToken' => $this->kamera->token() !== null,
            'mock' => config('pilahku.mock'),
            'ambang' => (float) config('pilahku.ambang_skor'),
        ]);
    }

    /** POST /admin/simulator-tong — "Kirim seperti kamera tong". */
    public function kirim(Request $request): RedirectResponse
    {
        // Hanya memastikan isian ada; aturan foto (gambar, jpg/png, maks 5 MB) tetap diperiksa FotoRequest di API.
        $data = $request->validate([
            'kode_perangkat' => ['required', 'string', 'max:30'],
            'foto' => ['required', 'file'],
        ], [
            'kode_perangkat.required' => 'Pilih tong sampah terlebih dahulu.',
            'foto.required' => 'Unggah foto sampah terlebih dahulu.',
            'foto.file' => 'Foto gagal diunggah. Coba pilih ulang filenya.',
        ]);

        if ($this->kamera->token() === null) {
            return back()->withInput()->withErrors([
                'kode_perangkat' => 'Token perangkat belum diatur. Isi PILAHKU_DEVICE_TOKENS di .env.',
            ]);
        }

        $hasil = $this->kamera->kirim($data['kode_perangkat'], $request->file('foto'));
        $idAktivitas = $hasil['json']['data']['id_aktivitas'] ?? null;
        $aktivitas = $idAktivitas ? AktivitasPemilahan::with(['pengguna', 'kategori'])->find($idAktivitas) : null;

        // Disimpan ke session sebagai array sederhana (bukan model) agar aman diserialisasi.
        return redirect()->route('admin.simulator-tong.index')
            ->withInput($request->only('kode_perangkat'))
            ->with('hasil_simulator', [
                'kode_perangkat' => $data['kode_perangkat'],
                'status' => $hasil['status'],
                'pesan' => $hasil['json']['message'] ?? '-',
                'errors' => collect($hasil['json']['errors'] ?? [])->flatten()->values()->all(),
                'hasil_tahap_1' => $hasil['json']['data']['hasil_tahap_1'] ?? null,
                'aktivitas' => $aktivitas ? [
                    'id' => $aktivitas->id_aktivitas,
                    'kode' => 'AKT-'.str_pad((string) $aktivitas->id_aktivitas, 4, '0', STR_PAD_LEFT),
                    'pemilik' => $aktivitas->pengguna?->nama_lengkap,
                    'kategori' => $aktivitas->kategori?->nama_kategori,
                    'status' => $aktivitas->status_verifikasi,
                    'poin' => (int) ($aktivitas->transaksiPoin()->value('jumlah_poin') ?? 0),
                    'alasan' => $aktivitas->alasan_penolakan,
                    'di_antrean' => AktivitasPemilahan::antreanManual()->whereKey($aktivitas->id_aktivitas)->exists(),
                ] : null,
            ]);
    }
}
