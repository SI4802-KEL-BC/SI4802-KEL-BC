<?php

namespace Tests\Feature\PBI13;

use App\Models\Pengguna;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PBI-13 · POST /pindai/deteksi: frame kamera diteruskan ke ml-service (YOLO) untuk pratinjau langsung.
 * ml-service di-fake dengan Http::fake; frame tidak boleh tersimpan.
 */
class DeteksiSampahTest extends TestCase
{
    private Pengguna $pengguna;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['pilahku.ai.driver' => 'http', 'pilahku.ai.url' => 'http://ml.test', 'pilahku.ambang_skor' => 0.70]);
        $this->pengguna = new Pengguna(['nama_lengkap' => 'Uji', 'peran' => 'User', 'status_akun' => 'aktif']);
        $this->pengguna->id_pengguna = 1;
    }

    private function frame(): UploadedFile
    {
        return UploadedFile::fake()->image('frame.jpg', 320, 240);
    }

    public function test_frame_diteruskan_ke_ml_service_dan_hasilnya_dikembalikan(): void
    {
        Http::fake(['ml.test/identifikasi' => Http::response(['label' => 'plastic', 'skor' => 0.9123])]);

        $this->actingAs($this->pengguna)
            ->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])
            ->assertOk()
            ->assertExactJson([
                'tersedia' => true,
                'label' => 'plastic',
                'skor' => 0.9123,
                'kategori' => 'Plastik',
                'ambang' => 0.7,
            ]);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://ml.test/identifikasi' && $r->isMultipart()
            && collect($r->data())->contains(fn ($bagian) => ($bagian['name'] ?? null) === 'foto'));
    }

    public function test_label_lainnya_tidak_punya_kategori(): void
    {
        Http::fake(['ml.test/*' => Http::response(['label' => 'lainnya', 'skor' => 0.97])]);

        $this->actingAs($this->pengguna)
            ->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])
            ->assertOk()
            ->assertJsonPath('tersedia', true)
            ->assertJsonPath('label', 'lainnya')
            ->assertJsonPath('kategori', null);
    }

    public function test_ml_service_mati_dilaporkan_tidak_tersedia(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->actingAs($this->pengguna)
            ->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])
            ->assertOk()
            ->assertJsonPath('tersedia', false)
            ->assertJsonPath('label', 'tidak_dikenal')
            ->assertJsonPath('kategori', null);
    }

    public function test_ml_service_error_500_juga_tidak_tersedia(): void
    {
        Http::fake(['ml.test/*' => Http::response(['detail' => 'error'], 500)]);

        $this->actingAs($this->pengguna)
            ->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])
            ->assertOk()
            ->assertJsonPath('tersedia', false);
    }

    public function test_frame_tidak_disimpan_ke_storage(): void
    {
        Http::fake(['ml.test/*' => Http::response(['label' => 'paper', 'skor' => 0.8])]);

        $this->actingAs($this->pengguna)->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])->assertOk();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_tanpa_login_ditolak(): void
    {
        Http::fake();

        $this->postJson(route('pindai.deteksi'), ['foto' => $this->frame()])->assertUnauthorized();
        $this->post(route('pindai.deteksi'), ['foto' => $this->frame()])->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_bukan_gambar_ditolak_tanpa_memanggil_ml_service(): void
    {
        Http::fake();

        $this->actingAs($this->pengguna)
            ->postJson(route('pindai.deteksi'), ['foto' => UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');
        Http::assertNothingSent();
    }
}
