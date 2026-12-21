<?php

namespace Tests\Feature\PBI17;

use App\Models\Pengguna;
use App\Services\PointBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SaldoPoinExceptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tc_17_08_pengguna_baru_melihat_saldo_nol_dan_keadaan_kosong(): void
    {
        $pengguna = Pengguna::factory()->create();

        $response = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('0 poin')
            ->assertSee('Dihitung dari 0 transaksi')
            ->assertSee('Belum ada poin')
            ->assertSee('Belum ada poin masuk dalam delapan minggu terakhir.');

        $this->assertSame(0, $response->viewData('saldoPoin'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 0, 0], $response->viewData('grafikMingguan')->pluck('poin')->all());
        $this->assertCount(0, $response->viewData('transaksiTerbaru'));
    }

    public function test_tc_17_09_gagal_memuat_data_menampilkan_pesan_dan_tautan_muat_ulang(): void
    {
        $pengguna = Pengguna::factory()->create();
        $service = Mockery::mock(PointBalanceService::class);
        $service->shouldReceive('dashboard')
            ->once()
            ->with($pengguna)
            ->andThrow(new RuntimeException('Simulated database failure'));
        $this->app->instance(PointBalanceService::class, $service);

        $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertStatus(503)
            ->assertViewIs('poin.error')
            ->assertSee('Saldo poin belum dapat dimuat')
            ->assertSee('Terjadi kesalahan saat memuat data saldo.')
            ->assertSee('Muat Ulang')
            ->assertSee('href="'.route('poin.index').'"', false);
    }
}
