<?php

namespace Tests\Feature\PBI11;

use App\Models\Pengguna;
use Database\Seeders\TitikLokasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(TitikLokasiSeeder::class);
    }

    /** TC-11-10 · Halaman dan endpoint data peta hanya dapat diakses setelah login. */
    public function test_tc_11_10_akses_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get(route('peta.index'))->assertRedirect(route('login'));
        $this->getJson(route('peta.data'))->assertUnauthorized();
    }

    /** TC-11-10 · Pengguna biasa dan Admin sama-sama dapat membuka halaman peta. */
    public function test_tc_11_10_pengguna_biasa_dan_admin_dapat_membuka_peta(): void
    {
        $this->actingAs(Pengguna::factory()->create())
            ->get(route('peta.index'))
            ->assertOk();

        $this->actingAs(Pengguna::factory()->admin()->create())
            ->get(route('peta.index'))
            ->assertOk();
    }
}
