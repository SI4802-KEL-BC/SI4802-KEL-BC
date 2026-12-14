<?php

namespace Tests\Feature\PBI11;

use App\Models\KategoriSampah;
use App\Models\Pengguna;
use Database\Seeders\TitikLokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaLokasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(TitikLokasiSeeder::class);
        $this->actingAs(Pengguna::factory()->create());
    }

    /** TC-11-01 · Halaman peta dapat dibuka dan menampilkan data titik aktif. */
    public function test_tc_11_01_halaman_peta_dan_titik_aktif_tampil(): void
    {
        $this->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Peta Tempat Sampah')
            ->assertSee('filter-kategori', false);

        $this->getJson(route('peta.data'))
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.kode', 'A1')
            ->assertJsonPath('data.1.kode', 'A2')
            ->assertJsonPath('data.2.kode', 'B1')
            ->assertJsonPath('data.3.kode', 'C3')
            ->assertJsonPath('data.4.kode', 'D1');
    }

    /** TC-11-02 · Lokasi nonaktif tidak dikirim, termasuk saat filter kategorinya dipilih. */
    public function test_tc_11_02_lokasi_nonaktif_tidak_ditampilkan(): void
    {
        $plastik = KategoriSampah::where('nama_kategori', 'Plastik')->firstOrFail();

        $this->getJson(route('peta.data', ['kategori' => $plastik->id_kategori]))
            ->assertOk()
            ->assertJsonMissing(['kode' => 'E3']);
    }

    /** TC-11-03 · Detail titik A2 memuat nama dan kategori Plastik serta Kertas. */
    public function test_tc_11_03_titik_a2_menampilkan_kategori_yang_diterima(): void
    {
        $response = $this->getJson(route('peta.data'));
        $a2 = collect($response->json('data'))->firstWhere('kode', 'A2');

        $this->assertNotNull($a2);
        $this->assertSame('Kantin TULT - A2', $a2['nama']);
        $this->assertEqualsCanonicalizing(['Plastik', 'Kertas'], collect($a2['kategori'])->pluck('nama')->all());
    }

    /** TC-11-04 · Filter Plastik hanya mengembalikan A1, A2, dan D1. */
    public function test_tc_11_04_filter_plastik_mengembalikan_titik_yang_sesuai(): void
    {
        $plastik = KategoriSampah::where('nama_kategori', 'Plastik')->firstOrFail();

        $this->getJson(route('peta.data', ['kategori' => $plastik->id_kategori]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.kode', 'A1')
            ->assertJsonPath('data.1.kode', 'A2')
            ->assertJsonPath('data.2.kode', 'D1');
    }

    /** TC-11-05 · Filter Semua mengembalikan seluruh titik aktif yang memiliki koordinat. */
    public function test_tc_11_05_filter_semua_mengembalikan_seluruh_titik_aktif(): void
    {
        $this->getJson(route('peta.data', ['kategori' => '']))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    /** TC-11-06 · Kategori aktif tanpa lokasi menampilkan kondisi kosong pada halaman peta. */
    public function test_tc_11_06_kategori_tanpa_lokasi_menampilkan_kondisi_kosong(): void
    {
        $kategori = KategoriSampah::create([
            'nama_kategori' => 'Kaca',
            'kode' => 'KCA',
            'warna_label' => '#64748b',
            'status' => 'aktif',
        ]);

        $this->getJson(route('peta.data', ['kategori' => $kategori->id_kategori]))
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $this->get(route('peta.index', ['kategori' => $kategori->id_kategori]))
            ->assertOk()
            ->assertSee('Lokasi belum tersedia untuk pilihan ini.');
    }
}
