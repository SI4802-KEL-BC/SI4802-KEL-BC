<?php

namespace Tests\Feature\PBI13;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\SesiPembuangan;
use App\Models\TransaksiPoin;
use App\Models\VerifikasiSampah;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\PBI13\Concerns\SiapkanPerangkat;
use Tests\TestCase;

/**
 * PBI-13 · Simulator tong (Admin, non-production) dan perintah `perangkat:kirim-foto`.
 * Keduanya mengirim foto ke endpoint kamera tong yang sama (POST /api/perangkat/foto) dengan token dari config.
 */
class SimulatorTongTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanPerangkat;

    private Pengguna $admin;

    private KategoriSampah $plastik;

    private AturanReward $aturan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPerangkat();
        $this->withoutVite();

        $this->admin = Pengguna::factory()->admin()->create(['nama_lengkap' => 'Admin Demo']);
        $this->plastik = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
        $this->aturan = AturanReward::factory()->create(['id_kategori' => $this->plastik->id_kategori, 'poin_per_satuan' => 10]);
        $this->lokasiMenerima($this->plastik);
    }

    /** Admin mengunggah foto lewat halaman simulator. */
    private function kirimLewatSimulator(?string $kode = null, ?UploadedFile $foto = null): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.simulator-tong.kirim'), [
            'kode_perangkat' => $kode ?? $this->lokasi->kode_perangkat,
            'foto' => $foto ?? $this->fotoPalsu(),
        ]);
    }

    // ---------------------------------------------------------------- Halaman & alur

    public function test_admin_membuka_simulator_dan_melihat_tong_beserta_sesi_aktif(): void
    {
        $this->pindai()->assertRedirect(route('pindai.index'));

        $this->actingAs($this->admin)->get(route('admin.simulator-tong.index'))
            ->assertOk()
            ->assertSee('Simulator Tong')
            ->assertSee($this->lokasi->kode_perangkat)
            ->assertSee('Sesi aktif · '.$this->pengguna->nama_lengkap, false)
            ->assertSee('Kirim seperti kamera tong')
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_simulator_mengirim_foto_lalu_aktivitas_terverifikasi_dengan_poin(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();

        $this->kirimLewatSimulator()
            ->assertRedirect(route('admin.simulator-tong.index'))
            ->assertSessionHas('hasil_simulator', fn (array $h) => $h['status'] === 201
                && $h['hasil_tahap_1'] === VerifikasiSampah::VALID
                && $h['aktivitas']['status'] === AktivitasPemilahan::TERVERIFIKASI
                && $h['aktivitas']['poin'] === 10);

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame($this->pengguna->id_pengguna, $aktivitas->id_pengguna); // milik pemindai QR, bukan Admin
        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, $aktivitas->status_verifikasi);
        $this->assertSame(SesiPembuangan::SELESAI, SesiPembuangan::sole()->status_sesi);
        Storage::disk('public')->assertExists($aktivitas->foto_bukti);

        $transaksi = TransaksiPoin::sole();
        $this->assertSame(10, (int) $transaksi->jumlah_poin);
        $this->assertSame('Perolehan', $transaksi->jenis);
        $this->assertSame($this->aturan->id_aturan, (int) $transaksi->id_aturan);

        // Hasil tampil di halaman simulator setelah redirect.
        $this->actingAs($this->admin)->get(route('admin.simulator-tong.index'))
            ->assertSee('HTTP 201')
            ->assertSee('AKT-'.str_pad((string) $aktivitas->id_aktivitas, 4, '0', STR_PAD_LEFT))
            ->assertSee('Terverifikasi');
    }

    public function test_simulator_hasil_ragu_masuk_antrean_admin(): void
    {
        $this->mockIdentifikasi('plastic', 0.55);
        $this->pindai();

        $this->kirimLewatSimulator()
            ->assertSessionHas('hasil_simulator', fn (array $h) => $h['status'] === 201
                && $h['hasil_tahap_1'] === VerifikasiSampah::RAGU
                && $h['aktivitas']['status'] === AktivitasPemilahan::MENUNGGU
                && $h['aktivitas']['di_antrean'] === true);

        $aktivitas = AktivitasPemilahan::sole();
        $this->actingAs($this->admin)->get(route('admin.simulator-tong.index'))
            ->assertSee('Tinjau di Verifikasi Manual')
            ->assertSee(route('admin.verifikasi.show', $aktivitas->id_aktivitas));
        $this->assertSame(0, TransaksiPoin::count());
    }

    public function test_simulator_kategori_tidak_diterima_lokasi_menjadi_ditolak(): void
    {
        KategoriSampah::factory()->create(['nama_kategori' => 'Organik']);
        $this->mockIdentifikasi('organik', 0.95);
        $this->pindai();

        $this->kirimLewatSimulator()
            ->assertSessionHas('hasil_simulator', fn (array $h) => $h['status'] === 201
                && $h['aktivitas']['status'] === AktivitasPemilahan::DITOLAK
                && $h['aktivitas']['alasan'] === 'Kategori tidak sesuai tempat sampah');

        $this->assertSame(AktivitasPemilahan::DITOLAK, AktivitasPemilahan::sole()->status_verifikasi);
    }

    public function test_tanpa_sesi_aktif_foto_ditolak_endpoint_dan_tidak_ada_aktivitas(): void
    {
        $this->kirimLewatSimulator()
            ->assertSessionHas('hasil_simulator', fn (array $h) => $h['status'] === 422
                && str_contains($h['pesan'], 'Pindai QR tong terlebih dahulu')
                && $h['aktivitas'] === null);

        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_validasi_foto_sama_dengan_endpoint_perangkat(): void
    {
        $this->pindai();

        // Bukan gambar: ditolak FotoRequest milik API, bukan aturan khusus simulator.
        $this->kirimLewatSimulator(foto: UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf'))
            ->assertSessionHas('hasil_simulator', fn (array $h) => $h['status'] === 422 && $h['errors'] !== []);

        $this->assertSame(0, AktivitasPemilahan::count());
        $this->assertSame(SesiPembuangan::AKTIF, SesiPembuangan::sole()->status_sesi);
    }

    public function test_isian_wajib_simulator(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.simulator-tong.index'))
            ->post(route('admin.simulator-tong.kirim'), [])
            ->assertRedirect(route('admin.simulator-tong.index'))
            ->assertSessionHasErrors([
                'kode_perangkat' => 'Pilih tong sampah terlebih dahulu.',
                'foto' => 'Unggah foto sampah terlebih dahulu.',
            ]);
    }

    // ---------------------------------------------------------------- Akses

    public function test_non_admin_ditolak_dan_tamu_diarahkan_ke_login(): void
    {
        $this->pindai();

        $this->actingAs($this->pengguna)->get(route('admin.simulator-tong.index'))->assertForbidden();
        $this->actingAs($this->pengguna)->post(route('admin.simulator-tong.kirim'), [
            'kode_perangkat' => $this->lokasi->kode_perangkat,
            'foto' => $this->fotoPalsu(),
        ])->assertForbidden();
        $this->assertSame(0, AktivitasPemilahan::count());

        auth()->logout();
        $this->get(route('admin.simulator-tong.index'))->assertRedirect(route('login'));
    }

    public function test_di_production_halaman_simulator_404_dan_menu_hilang(): void
    {
        // Menu tampil di non-production.
        $this->actingAs($this->admin)->get(route('admin.verifikasi.index'))
            ->assertSee('Simulator Tong')
            ->assertSee(route('admin.simulator-tong.index'));

        $this->app['env'] = 'production';
        // Di luar APP_ENV=testing CSRF ikut aktif; dimatikan agar yang diuji adalah penjaga production-nya.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->actingAs($this->admin)->get(route('admin.simulator-tong.index'))->assertNotFound();
        $this->actingAs($this->admin)->post(route('admin.simulator-tong.kirim'), [
            'kode_perangkat' => $this->lokasi->kode_perangkat,
            'foto' => $this->fotoPalsu(),
        ])->assertNotFound();

        $this->actingAs($this->admin)->get(route('admin.verifikasi.index'))
            ->assertOk()
            ->assertDontSee('Simulator Tong')
            ->assertDontSee(route('admin.simulator-tong.index'));
    }

    // ---------------------------------------------------------------- Perintah artisan

    public function test_perintah_kirim_foto_membuat_aktivitas(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();
        $foto = $this->fotoPalsu(); // disimpan di variabel agar file sementaranya tidak terhapus
        $path = $foto->getPathname();

        $this->artisan('perangkat:kirim-foto', ['kode' => $this->lokasi->kode_perangkat, 'path_foto' => $path])
            ->expectsOutputToContain('HTTP 201')
            ->assertSuccessful();

        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, AktivitasPemilahan::sole()->status_verifikasi);
        $this->assertFileExists($path); // file sumber tidak dipindahkan
    }

    public function test_perintah_kirim_foto_gagal_bila_file_tidak_ada_atau_tanpa_sesi(): void
    {
        $this->artisan('perangkat:kirim-foto', ['kode' => $this->lokasi->kode_perangkat, 'path_foto' => 'tidak/ada.jpg'])
            ->expectsOutputToContain('File foto tidak ditemukan')
            ->assertFailed();

        $foto = $this->fotoPalsu();
        $this->artisan('perangkat:kirim-foto', ['kode' => $this->lokasi->kode_perangkat, 'path_foto' => $foto->getPathname()])
            ->expectsOutputToContain('HTTP 422')
            ->assertFailed();

        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_perintah_kirim_foto_ditolak_di_production(): void
    {
        $this->pindai();
        $this->app['env'] = 'production';
        $foto = $this->fotoPalsu();

        $this->artisan('perangkat:kirim-foto', ['kode' => $this->lokasi->kode_perangkat, 'path_foto' => $foto->getPathname()])
            ->expectsOutputToContain('tidak bisa dijalankan di production')
            ->assertFailed();

        $this->assertSame(0, AktivitasPemilahan::count());
    }
}
