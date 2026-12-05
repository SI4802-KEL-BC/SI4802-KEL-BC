<?php

namespace Tests\Feature\PBI17;

use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaldoPoinAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tc_17_10_pengguna_hanya_dapat_melihat_saldo_miliknya_sendiri(): void
    {
        $penggunaA = Pengguna::factory()->create();
        $penggunaB = Pengguna::factory()->create();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $penggunaA->id_pengguna,
            'jumlah_poin' => 250,
            'keterangan' => 'Transaksi milik A',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $penggunaB->id_pengguna,
            'jumlah_poin' => 900,
            'keterangan' => 'Transaksi milik B',
        ]);

        $response = $this->actingAs($penggunaA)->get(route('poin.index', ['id_pengguna' => $penggunaB->id_pengguna]))
            ->assertOk()
            ->assertSee('250 poin')
            ->assertSee('Transaksi milik A')
            ->assertDontSee('Transaksi milik B')
            ->assertDontSee('900 poin');

        $this->assertSame(250, $response->viewData('saldoPoin'));
        $this->assertSame([$penggunaA->id_pengguna], $response->viewData('transaksiTerbaru')->pluck('id_pengguna')->unique()->all());
    }

    public function test_tc_17_11_akses_tanpa_login_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('poin.index'))
            ->assertRedirect(route('login'));
    }
}
