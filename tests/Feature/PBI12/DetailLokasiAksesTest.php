<?php

namespace Tests\Feature\PBI12;

use App\Models\LokasiTempatSampah;
use App\Models\Pengguna;
use Database\Seeders\TitikLokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SCRUM-35 · PBI-12 Akses & Penanganan Lokasi Nonaktif / Tidak Ditemukan
 */
class DetailLokasiAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(TitikLokasiSeeder::class);
    }

    /** TC-12-08 · Lokasi nonaktif (E3) tidak dapat dibuka dan menampilkan pesan tidak lagi tersedia. */
    public function test_tc_12_08_lokasi_nonaktif_tidak_dapat_dibuka(): void
    {
        $titikE3 = LokasiTempatSampah::where('kode_titik', 'E3')->firstOrFail();
        $this->assertSame('nonaktif', $titikE3->status);

        $this->actingAs(Pengguna::factory()->create())
            ->get(route('peta.show', $titikE3->id_lokasi))
            ->assertNotFound()
            ->assertSee('Lokasi tidak lagi tersedia.')
            ->assertSee('Kembali ke Peta')
            ->assertSee('href="'.route('peta.index').'"', false);
    }

    /** TC-12-09 · Membuka ID lokasi yang tidak ada mengembalikan 404. */
    public function test_tc_12_09_lokasi_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->actingAs(Pengguna::factory()->create())
            ->get('/peta/9999')
            ->assertNotFound()
            ->assertSee('Lokasi tidak lagi tersedia.');
    }

    /** TC-12-10 · Pengguna yang belum login diarahkan ke halaman login; pengguna & admin dapat mengakses detail. */
    public function test_tc_12_10_akses_halaman_detail_memerlukan_login(): void
    {
        $titikA2 = LokasiTempatSampah::where('kode_titik', 'A2')->firstOrFail();

        $this->get(route('peta.show', $titikA2->id_lokasi))
            ->assertRedirect(route('login'));

        $this->actingAs(Pengguna::factory()->create())
            ->get(route('peta.show', $titikA2->id_lokasi))
            ->assertOk();

        $this->actingAs(Pengguna::factory()->admin()->create())
            ->get(route('peta.show', $titikA2->id_lokasi))
            ->assertOk();
    }
}
