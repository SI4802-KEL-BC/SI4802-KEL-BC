<?php

namespace Tests\Feature\PBI11;

use App\Models\Pengguna;
use Database\Seeders\TitikLokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaPencarianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(TitikLokasiSeeder::class);
        $this->actingAs(Pengguna::factory()->create());
    }

    /** TC-11-07 · Pencarian nama area Kantin dan kode titik B1 bekerja. */
    public function test_tc_11_07_pencarian_nama_lokasi_dan_kode_titik(): void
    {
        $this->getJson(route('peta.data', ['q' => 'Kantin']))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.kode', 'A1')
            ->assertJsonPath('data.1.kode', 'A2')
            ->assertJsonPath('data.2.kode', 'C3');

        $this->getJson(route('peta.data', ['q' => 'B1']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode', 'B1');
    }

    /** TC-11-08 · Pencarian yang tidak menemukan lokasi mengembalikan data kosong. */
    public function test_tc_11_08_pencarian_tanpa_hasil_mengembalikan_array_kosong(): void
    {
        $this->getJson(route('peta.data', ['q' => 'zzz']))
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}
