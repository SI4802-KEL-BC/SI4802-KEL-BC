<?php

namespace Tests\Feature\PBI12;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use App\Models\Pengguna;
use Database\Seeders\TitikLokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SCRUM-35 · PBI-12 Melihat Detail Lokasi Tempat Sampah (UC-12)
 */
class DetailLokasiTest extends TestCase
{
    use RefreshDatabase;

    private LokasiTempatSampah $titikA2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(TitikLokasiSeeder::class);

        KategoriSampah::where('nama_kategori', 'Plastik')->update([
            'karakteristik' => 'Botol plastik, Gelas kemasan',
        ]);
        KategoriSampah::where('nama_kategori', 'Kertas')->update([
            'karakteristik' => 'Kardus, Kertas HVS',
        ]);
        KategoriSampah::where('nama_kategori', 'Organik')->update([
            'karakteristik' => 'Sisa makanan, Daun kering',
        ]);

        $this->titikA2 = LokasiTempatSampah::where('kode_titik', 'A2')->firstOrFail();
        $this->actingAs(Pengguna::factory()->create());
    }

    /** TC-12-01 & TC-12-02 · Titik pada peta dan daftar lokasi menyediakan tautan detail. */
    public function test_tc_12_01_dan_02_peta_dan_daftar_menyediakan_tautan_detail(): void
    {
        $expectedDetailUrl = route('peta.show', $this->titikA2->id_lokasi);

        $response = $this->getJson(route('peta.data'))->assertOk();
        $a2 = collect($response->json('data'))->firstWhere('kode', 'A2');

        $this->assertNotNull($a2);
        $this->assertSame($expectedDetailUrl, $a2['detail_url']);

        $this->get(route('peta.index'))
            ->assertOk()
            ->assertSee('Lihat detail');
    }

    /** TC-12-03 · Detail menampilkan nama lokasi, kode titik, area, status, koordinat, dan mini-peta. */
    public function test_tc_12_03_detail_menampilkan_identitas_titik_dan_koordinat(): void
    {
        $this->get(route('peta.show', $this->titikA2->id_lokasi))
            ->assertOk()
            ->assertSee('Kantin TULT - A2')
            ->assertSee('A2')
            ->assertSee('Kantin TULT')
            ->assertSee('Aktif')
            ->assertSee('-6.9746')
            ->assertSee('107.6305')
            ->assertSee('peta-detail', false);
    }

    /** TC-12-04 · Kategori diterima & tidak diterima ditandai berbeda, jenis sampah dikelompokkan per kategori. */
    public function test_tc_12_04_detail_menampilkan_kategori_dan_jenis_sampah_per_kategori(): void
    {
        $nonaktifKategori = KategoriSampah::create([
            'nama_kategori' => 'B3 Lama',
            'kode' => 'B3L',
            'warna_label' => '#ef4444',
            'karakteristik' => 'Baterai bekas',
            'status' => 'nonaktif',
        ]);
        $this->titikA2->kategori()->attach($nonaktifKategori->id_kategori);

        $this->get(route('peta.show', $this->titikA2->id_lokasi))
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Botol plastik')
            ->assertSee('Gelas kemasan')
            ->assertSee('Kertas')
            ->assertSee('Kardus')
            ->assertSee('Kertas HVS')
            ->assertSee('Diterima')
            ->assertSee('Organik')
            ->assertSee('Tidak diterima')
            ->assertDontSee('Sisa makanan')
            ->assertDontSee('B3 Lama');
    }

    /** TC-12-05 · Fasilitas titik ditampilkan di halaman detail. */
    public function test_tc_12_05_detail_menampilkan_fasilitas_titik(): void
    {
        $this->get(route('peta.show', $this->titikA2->id_lokasi))
            ->assertOk()
            ->assertSee('Tong terpisah')
            ->assertSee('area beratap')
            ->assertSee('dekat wastafel');

        $tanpaFasilitas = LokasiTempatSampah::create([
            'nama_lokasi' => 'Titik Polos',
            'kode_titik' => 'Z9',
            'area' => 'Kampus',
            'kode_perangkat' => 'PRK-Z9',
            'latitude' => -6.9741,
            'longitude' => 107.6301,
            'fasilitas' => null,
            'status' => 'aktif',
        ]);

        $this->get(route('peta.show', $tanpaFasilitas->id_lokasi))
            ->assertOk()
            ->assertSee('Informasi fasilitas belum ditambahkan.');
    }

    /** TC-12-06 · Tombol Kembali ke Peta mengarah ke halaman peta (PBI-11). */
    public function test_tc_12_06_tombol_kembali_ke_peta_tersedia(): void
    {
        $this->get(route('peta.show', $this->titikA2->id_lokasi))
            ->assertOk()
            ->assertSee('Kembali ke Peta')
            ->assertSee('href="'.route('peta.index').'"', false);
    }

    /** TC-12-07 · Tombol Catat Aktivitas di Titik Ini mengarah ke PBI-13 dengan lokasi terpilih. */
    public function test_tc_12_07_tombol_catat_aktivitas_mengarah_ke_pbi13_dengan_lokasi_terpilih(): void
    {
        $tautanPindai = route('pindai.index', [
            'lokasi' => $this->titikA2->id_lokasi,
            'kode' => $this->titikA2->kode_perangkat,
        ]);

        $this->get(route('peta.show', $this->titikA2->id_lokasi))
            ->assertOk()
            ->assertSee('Catat Aktivitas di Titik Ini')
            ->assertSee('href="'.e($tautanPindai).'"', false);

        $this->get($tautanPindai)
            ->assertOk()
            ->assertSee('value="'.$this->titikA2->kode_perangkat.'"', false);
    }
}
