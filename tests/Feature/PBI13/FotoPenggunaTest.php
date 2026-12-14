<?php

namespace Tests\Feature\PBI13;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\SesiPembuangan;
use App\Models\VerifikasiSampah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\PBI13\Concerns\SiapkanPerangkat;
use Tests\TestCase;

/**
 * PBI-13 · POST /pindai/foto: pengguna yang sudah memindai QR tong mengirim foto sampah dari kamera HP/laptop
 * atau upload. Memakai TerimaFotoSesi yang sama dengan API kamera tong.
 */
class FotoPenggunaTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanPerangkat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPerangkat();
        $this->withoutVite();

        $plastik = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
        AturanReward::factory()->create(['id_kategori' => $plastik->id_kategori, 'poin_per_satuan' => 10]);
        $this->lokasiMenerima($plastik);
    }

    private function kirim(?Pengguna $pengguna = null, ?UploadedFile $foto = null, bool $json = false)
    {
        $data = ['foto' => $foto ?? $this->fotoPalsu()];
        $this->actingAs($pengguna ?? $this->pengguna);

        return $json ? $this->postJson(route('pindai.foto'), $data) : $this->post(route('pindai.foto'), $data);
    }

    public function test_dengan_sesi_aktif_aktivitas_dibuat_diverifikasi_lalu_ke_detail(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();

        $this->kirim()->assertRedirect()->assertSessionHasNoErrors();

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame($this->pengguna->id_pengguna, $aktivitas->id_pengguna);
        $this->assertSame($this->lokasi->id_lokasi, $aktivitas->id_lokasi);
        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, $aktivitas->status_verifikasi);
        $this->assertSame(SesiPembuangan::SELESAI, SesiPembuangan::sole()->status_sesi);
        $this->assertSame(1, VerifikasiSampah::where('id_aktivitas', $aktivitas->id_aktivitas)->where('tahap', 1)->count());
        Storage::disk('public')->assertExists($aktivitas->foto_bukti);

        $this->get(route('pindai.index'))->assertDontSee('Foto Sampahmu'); // sesi selesai
        $this->kirim()->assertRedirect(route('pindai.index'));          // kiriman berikutnya tanpa sesi
    }

    public function test_versi_json_untuk_kamera_mengembalikan_alamat_detail(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();

        $resp = $this->kirim(json: true)->assertCreated()
            ->assertJsonPath('data.status_verifikasi', AktivitasPemilahan::TERVERIFIKASI)
            ->assertJsonPath('data.hasil_tahap_1', VerifikasiSampah::VALID);

        $resp->assertJsonPath('redirect', route('aktivitas.show', AktivitasPemilahan::sole()));
    }

    public function test_redirect_ke_detail_aktivitas(): void
    {
        $this->mockIdentifikasi('plastic', 0.55);
        $this->pindai();

        $resp = $this->kirim();
        $resp->assertRedirect(route('aktivitas.show', AktivitasPemilahan::sole()));
        $this->assertSame(AktivitasPemilahan::MENUNGGU, AktivitasPemilahan::sole()->status_verifikasi); // skor rendah => Ragu
    }

    public function test_tanpa_sesi_aktif_ditolak_dengan_pesan_pindai_qr_dulu(): void
    {
        $this->kirim()->assertRedirect(route('pindai.index'))
            ->assertSessionHasErrors(['foto' => 'Pindai QR tong dulu sebelum mengirim foto.']);

        $this->kirim(json: true)->assertUnprocessable()
            ->assertJsonPath('message', 'Pindai QR tong dulu sebelum mengirim foto.');

        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_sesi_milik_pengguna_lain_tidak_bisa_dipakai(): void
    {
        $this->pindai(); // sesi aktif milik $this->pengguna
        $orangLain = Pengguna::factory()->create();

        $this->kirim($orangLain)->assertSessionHasErrors(['foto' => 'Pindai QR tong dulu sebelum mengirim foto.']);

        $this->assertSame(0, AktivitasPemilahan::count());
        $this->assertSame(SesiPembuangan::AKTIF, SesiPembuangan::sole()->status_sesi);
    }

    public function test_sesi_kedaluwarsa_ditandai_dan_pesannya_jelas(): void
    {
        $this->pindai();
        $this->travel(config('pilahku.session_ttl') + 10)->seconds();

        $this->kirim()->assertSessionHasErrors([
            'foto' => 'Sesi pembuangan telah kedaluwarsa. Pindai QR tong lagi untuk memulai sesi baru.',
        ]);

        $this->assertSame(SesiPembuangan::KEDALUWARSA, SesiPembuangan::sole()->status_sesi);
        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_tong_yang_dinonaktifkan_saat_sesi_berjalan_ditolak(): void
    {
        $this->pindai();
        $this->lokasi->update(['status' => 'nonaktif']);

        $this->kirim()->assertSessionHasErrors('foto');
        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_dua_kiriman_untuk_satu_sesi_tidak_menghasilkan_aktivitas_ganda(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();

        $this->kirim(json: true)->assertCreated();
        $this->kirim(json: true)->assertUnprocessable();
        // Kamera tong mengirim foto untuk sesi yang sama: juga ditolak.
        $this->kirimFoto()->assertUnprocessable();

        $this->assertSame(1, AktivitasPemilahan::count());
        $this->assertSame(1, VerifikasiSampah::count());
    }

    public function test_foto_bukan_gambar_ditolak_validasi_yang_sama_dengan_api_perangkat(): void
    {
        $this->pindai();

        $this->kirim(foto: UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf'))
            ->assertSessionHasErrors(['foto' => 'File harus berupa gambar.']);
        $this->kirim(foto: UploadedFile::fake()->image('besar.jpg')->size(6000))
            ->assertSessionHasErrors(['foto' => 'Ukuran foto maksimal 5 MB.']);

        $this->assertSame(0, AktivitasPemilahan::count());
        $this->assertSame(SesiPembuangan::AKTIF, SesiPembuangan::sole()->status_sesi);
    }

    public function test_ml_service_mati_saat_upload_hasilnya_ragu_masuk_antrean_admin(): void
    {
        config(['pilahku.ai.driver' => 'http', 'pilahku.ai.url' => 'http://ml.test']);
        Http::fake(fn () => throw new ConnectionException('Connection refused'));
        $this->pindai();

        $this->kirim()->assertRedirect(route('aktivitas.show', AktivitasPemilahan::sole()));

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame(AktivitasPemilahan::MENUNGGU, $aktivitas->status_verifikasi);
        $this->assertSame(VerifikasiSampah::RAGU, VerifikasiSampah::sole()->hasil);
        $this->assertTrue(AktivitasPemilahan::antreanManual()->whereKey($aktivitas->id_aktivitas)->exists());
    }

    public function test_model_asli_dipanggil_dengan_foto_yang_tersimpan(): void
    {
        config(['pilahku.ai.driver' => 'http', 'pilahku.ai.url' => 'http://ml.test']);
        Http::fake(['ml.test/identifikasi' => Http::response(['label' => 'plastic', 'skor' => 0.88])]);
        $this->pindai();

        $this->kirim()->assertRedirect();

        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, AktivitasPemilahan::sole()->status_verifikasi);
        $this->assertSame('plastic', VerifikasiSampah::sole()->label_terdeteksi);
        Http::assertSentCount(1);
    }

    public function test_tanpa_login_diarahkan_ke_login(): void
    {
        $this->post(route('pindai.foto'), ['foto' => $this->fotoPalsu()])->assertRedirect(route('login'));
        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_halaman_pindai_saat_sesi_aktif_menampilkan_kartu_foto_bukan_pemindai_qr(): void
    {
        $this->pindai();

        $this->get(route('pindai.index'))->assertOk()
            ->assertSee('Foto Sampahmu')
            ->assertSee('id="kartu-foto"', false)
            ->assertSee('data-url-deteksi="'.route('pindai.deteksi').'"', false)
            ->assertSee('capture="environment"', false)
            ->assertSee('Ambil foto sekarang')
            ->assertDontSee('Nyalakan kamera &amp; pindai', false);

        // Tanpa sesi: pemindai QR seperti biasa.
        $this->actingAs(Pengguna::factory()->create())->get(route('pindai.index'))
            ->assertSee('Nyalakan kamera &amp; pindai', false)
            ->assertDontSee('id="kartu-foto"', false);
    }
}
