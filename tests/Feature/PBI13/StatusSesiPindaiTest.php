<?php

namespace Tests\Feature\PBI13;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\SesiPembuangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\PBI13\Concerns\SiapkanPerangkat;
use Tests\TestCase;

/**
 * PBI-13 · Setelah QR tong dipindai, halaman Pindai menunggu foto dari kamera tong lewat
 * GET /pindai/sesi/{sesi}/status, lalu pindah ke detail aktivitas (hasil verifikasi) begitu foto masuk.
 */
class StatusSesiPindaiTest extends TestCase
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

    private function urlStatus(SesiPembuangan $sesi): string
    {
        return route('pindai.sesi.status', $sesi->id_sesi);
    }

    public function test_halaman_pindai_menunggu_foto_setelah_qr_dipindai(): void
    {
        $this->pindai();
        $sesi = SesiPembuangan::sole();

        $this->actingAs($this->pengguna)->get(route('pindai.index'))
            ->assertOk()
            ->assertSee('Menunggu foto dari kamera tong')
            ->assertSee('data-url-status="'.$this->urlStatus($sesi).'"', false);

        $this->actingAs($this->pengguna)->getJson($this->urlStatus($sesi))
            ->assertOk()
            ->assertJsonPath('status_sesi', SesiPembuangan::AKTIF)
            ->assertJsonPath('aktivitas', null)
            ->assertJson(fn ($json) => $json->where('sisa_detik', fn ($sisa) => $sisa > 0)->etc());
    }

    public function test_setelah_foto_masuk_status_mengarah_ke_detail_aktivitas(): void
    {
        $this->mockIdentifikasi('plastic', 0.92);
        $this->pindai();
        $sesi = SesiPembuangan::sole();

        $this->kirimFoto()->assertCreated();
        $aktivitas = AktivitasPemilahan::sole();

        $this->actingAs($this->pengguna)->getJson($this->urlStatus($sesi))
            ->assertOk()
            ->assertJsonPath('status_sesi', SesiPembuangan::SELESAI)
            ->assertJsonPath('sisa_detik', 0)
            ->assertJsonPath('aktivitas.id', $aktivitas->id_aktivitas)
            ->assertJsonPath('aktivitas.status_verifikasi', AktivitasPemilahan::TERVERIFIKASI)
            ->assertJsonPath('aktivitas.url', route('aktivitas.show', $aktivitas));

        // Halaman tujuan menampilkan hasil verifikasi.
        $this->actingAs($this->pengguna)->get(route('aktivitas.show', $aktivitas))
            ->assertOk()
            ->assertSee('Aktivitas terverifikasi · +10 poin');
    }

    public function test_sesi_lewat_batas_tanpa_foto_menjadi_kedaluwarsa(): void
    {
        $this->pindai();
        $sesi = SesiPembuangan::sole();
        $this->travel(config('pilahku.session_ttl') + 5)->seconds();

        $this->actingAs($this->pengguna)->getJson($this->urlStatus($sesi))
            ->assertOk()
            ->assertJsonPath('status_sesi', SesiPembuangan::KEDALUWARSA)
            ->assertJsonPath('aktivitas', null);

        $this->assertSame(SesiPembuangan::KEDALUWARSA, $sesi->fresh()->status_sesi);
        $this->assertSame(0, AktivitasPemilahan::count());
    }

    public function test_status_sesi_hanya_untuk_pemiliknya(): void
    {
        $this->pindai();
        $sesi = SesiPembuangan::sole();

        $this->actingAs(Pengguna::factory()->create())->getJson($this->urlStatus($sesi))->assertNotFound();

        auth()->logout();
        $this->getJson($this->urlStatus($sesi))->assertUnauthorized();
        $this->get($this->urlStatus($sesi))->assertRedirect(route('login'));
    }
}
