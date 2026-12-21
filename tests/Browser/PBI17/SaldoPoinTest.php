<?php

namespace Tests\Browser\PBI17;

use App\Models\AturanReward;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

class SaldoPoinTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-17-01: pengguna melihat saldo dan elemen utama dashboard reward point. */
    public function test_tc_17_01_pengguna_membuka_dashboard_saldo_reward_point(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jumlah_poin' => 75,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Poin Saya')
                ->assertSee('75')
                ->assertSee('Saldo reward point')
                ->assertSee('Poin masuk')
                ->assertSee('Poin masuk per minggu')
                ->assertSee('Transaksi terbaru')
                ->assertSee('Cara mendapatkan poin');
        });
    }

    /** TC-17-02: saldo memakai seluruh transaksi, termasuk pengurangan/koreksi. */
    public function test_tc_17_02_saldo_menghitung_seluruh_transaksi(): void
    {
        $pengguna = $this->pengguna();
        foreach (range(1, 29) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'jumlah_poin' => 45,
                'keterangan' => 'Perolehan '.$nomor,
            ]);
        }
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jumlah_poin' => 30,
            'keterangan' => 'Perolehan tambahan',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Koreksi',
            'jumlah_poin' => -85,
            'keterangan' => 'Koreksi poin',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('1.250')
                ->assertSee('Dihitung dari 31 transaksi');
        });
    }

    /** TC-17-05: dashboard hanya menampilkan empat transaksi terbaru serta tautan riwayat. */
    public function test_tc_17_05_menampilkan_empat_transaksi_terbaru_dan_tautan_riwayat(): void
    {
        $pengguna = $this->pengguna();
        foreach (range(1, 5) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tanggal' => now()->subDays($nomor)->setTime(12, 0),
                'jumlah_poin' => $nomor,
                'keterangan' => 'Transaksi Dusk '.$nomor,
            ]);
        }

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Transaksi Dusk 1')
                ->assertSee('Transaksi Dusk 2')
                ->assertSee('Transaksi Dusk 3')
                ->assertSee('Transaksi Dusk 4')
                ->assertDontSee('Transaksi Dusk 5')
                ->assertSee('Lihat semua riwayat')
                ->assertSee('Riwayat Transaksi')
                ->assertPresent('a[href$="/transaksi"]');
        });
    }

    /** TC-17-07: panel cara memperoleh poin hanya menampilkan aturan aktif yang berlaku. */
    public function test_tc_17_07_panel_hanya_menampilkan_aturan_reward_aktif(): void
    {
        $pengguna = $this->pengguna();
        AturanReward::factory()->create([
            'kode_aturan' => 'RWD-DUSK-A',
            'nama_aturan' => 'Aturan reward aktif Dusk',
            'status' => 'aktif',
            'berlaku_mulai' => today()->subDay(),
        ]);
        AturanReward::factory()->create([
            'kode_aturan' => 'RWD-DUSK-N',
            'nama_aturan' => 'Aturan reward nonaktif Dusk',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Aturan reward aktif Dusk')
                ->assertDontSee('Aturan reward nonaktif Dusk');
        });
    }

    /** TC-17-08: halaman saldo meminta login dan petugas login dapat melihat dashboard miliknya. */
    public function test_tc_17_08_akses_halaman_saldo_memerlukan_login(): void
    {
        $petugas = Pengguna::factory()->create(['peran' => 'Petugas']);

        $this->browse(function (Browser $browser) use ($petugas): void {
            $browser->visit('/poin')->assertPathIs('/login');

            $browser->loginAs($petugas)
                ->visit('/poin')
                ->assertSee('Poin Saya');
        });
    }
}
