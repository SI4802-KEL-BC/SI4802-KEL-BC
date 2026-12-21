<?php

namespace App\Http\Controllers;

use App\Http\Requests\FotoPenggunaRequest;
use App\Models\AktivitasPemilahan;
use App\Models\LokasiTempatSampah;
use App\Models\SesiPembuangan;
use App\Services\HttpVerifikasiOtomatisService;
use App\Services\PindaiTongService;
use App\Services\TerimaFotoSesi;
use App\Services\VerifikasiOtomatisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengguna memindai QR yang tertempel di tong sampah (kamera HP/laptop atau memasukkan kode tong). */
class PindaiController extends Controller
{
    public function __construct(private readonly PindaiTongService $pindai) {}

    /** GET /pindai — status sesi, pemindai kamera, input kode tong, aktivitas terakhir. */
    public function index(Request $request): View
    {
        $idPengguna = $request->user()->id_pengguna;

        return view('pindai', [
            'sessionTtl' => (int) config('pilahku.session_ttl'),
            // Sesi yang sedang menunggu foto dari kamera tong, bila ada.
            'sesiAktif' => SesiPembuangan::with('lokasi')
                ->where('id_pengguna', $idPengguna)
                ->where('status_sesi', SesiPembuangan::AKTIF)
                ->where('kedaluwarsa_pada', '>', now())
                ->latest('waktu_scan')
                ->first(),
            // Tiga aktivitas terakhir milik pengguna.
            'aktivitasTerbaru' => AktivitasPemilahan::with(['kategori', 'lokasi'])
                ->where('id_pengguna', $idPengguna)
                ->orderByDesc('tanggal_waktu')
                ->orderByDesc('id_aktivitas')
                ->limit(3)
                ->get(),
        ]);
    }

    /**
     * GET /pindai/sesi/{sesi}/status — dipanggil berkala oleh halaman Pindai selama sesi menunggu foto.
     * Begitu kamera tong mengirim foto (sesi Selesai), halaman pindah ke detail aktivitas yang berisi hasil verifikasi.
     */
    public function statusSesi(Request $request, SesiPembuangan $sesi): JsonResponse
    {
        // Sesi milik orang lain dianggap tidak ada.
        abort_unless((int) $sesi->id_pengguna === (int) $request->user()->id_pengguna, 404);

        if ($sesi->status_sesi === SesiPembuangan::AKTIF && $sesi->sudahLewatBatas()) {
            $sesi->kedaluwarsakan(); // tanpa foto sampai batas waktu: tidak ada aktivitas
        }

        $aktivitas = $sesi->status_sesi === SesiPembuangan::SELESAI ? $sesi->aktivitas()->first() : null;

        return response()->json([
            'status_sesi' => $sesi->status_sesi,
            'sisa_detik' => $sesi->status_sesi === SesiPembuangan::AKTIF
                ? max(0, $sesi->kedaluwarsa_pada->timestamp - now()->timestamp)
                : 0,
            'aktivitas' => $aktivitas ? [
                'id' => $aktivitas->id_aktivitas,
                'status_verifikasi' => $aktivitas->status_verifikasi,
                'url' => route('aktivitas.show', $aktivitas),
            ] : null,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * POST /pindai/deteksi — satu frame kamera (kecil, ±320 px) dikirim ke model identifikasi untuk pratinjau langsung.
     * Frame hanya dibaca dari file sementara upload dan TIDAK disimpan ke storage.
     */
    public function deteksi(Request $request, VerifikasiOtomatisService $model): JsonResponse
    {
        $request->validate(['foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $hasil = $model->identifikasi($request->file('foto')->getRealPath());
        $tersedia = ! ($hasil['label'] === HttpVerifikasiOtomatisService::TIDAK_DIKENAL && $hasil['skor'] <= 0.0);

        return response()->json([
            'tersedia' => $tersedia,
            'label' => $hasil['label'],
            'skor' => round((float) $hasil['skor'], 4),
            // Nama kategori (bahasa Indonesia) dari config label_kategori; null = tidak dikenali (mis. "lainnya").
            'kategori' => config('pilahku.label_kategori.'.strtolower($hasil['label'])),
            'ambang' => (float) config('pilahku.ambang_skor'),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * POST /pindai/foto — foto sampah dari kamera HP/laptop atau upload, untuk sesi aktif milik pengguna.
     * Memakai TerimaFotoSesi yang sama dengan kamera tong (API perangkat). Berhasil => detail aktivitas.
     */
    public function foto(FotoPenggunaRequest $request, TerimaFotoSesi $terimaFoto): JsonResponse|RedirectResponse
    {
        $hasil = $terimaFoto->untukPengguna($request->user(), $request->file('foto'));

        if (! $hasil['ok']) {
            return $request->expectsJson()
                ? response()->json(['message' => $hasil['pesan']], 422)
                : redirect()->route('pindai.index')->withErrors(['foto' => $hasil['pesan']]);
        }

        $tujuan = route('aktivitas.show', $hasil['aktivitas']);

        return $request->expectsJson()
            ? response()->json([
                'message' => $hasil['pesan'],
                'redirect' => $tujuan,
                'data' => [
                    'id_aktivitas' => $hasil['aktivitas']->id_aktivitas,
                    'status_verifikasi' => $hasil['aktivitas']->status_verifikasi,
                    'hasil_tahap_1' => $hasil['verifikasi']->hasil,
                ],
            ], 201)
            : redirect($tujuan)->with('status', 'Foto sampah diterima dan sudah diperiksa otomatis.');
    }

    /** GET /pindai/{kode} — tujuan URL di QR tong (dibuka kamera bawaan HP atau pemindai di halaman ini). */
    public function mulai(Request $request, string $kode): RedirectResponse
    {
        return $this->proses($request, $kode);
    }

    /** POST /pindai — memasukkan kode tong secara manual (cadangan bila kamera tidak bisa dipakai). */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['kode_perangkat' => ['required', 'string', 'max:30']],
            ['kode_perangkat.required' => 'Masukkan kode tong sampah.'],
        );

        return $this->proses($request, $data['kode_perangkat']);
    }

    private function proses(Request $request, string $kode): RedirectResponse
    {
        $kode = trim($kode);
        $lokasi = LokasiTempatSampah::where('kode_perangkat', $kode)->first();

        if (! $lokasi) {
            return redirect()->route('pindai.index')
                ->withInput(['kode_perangkat' => $kode])
                ->withErrors(['kode_perangkat' => "Kode tong \"{$kode}\" tidak dikenali. Pastikan QR atau kodenya benar."]);
        }

        $hasil = $this->pindai->mulai($request->user(), $lokasi);

        if (! $hasil['ok']) {
            return redirect()->route('pindai.index')->withErrors(['kode_perangkat' => $hasil['pesan']]);
        }

        return redirect()->route('pindai.index')->with('status', $hasil['pesan']);
    }
}
