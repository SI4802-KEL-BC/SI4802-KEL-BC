<?php

namespace Tests\Browser\PBI17;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use App\Models\VerifikasiSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

class SaldoPoinTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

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

    public function test_tc_17_03_ringkasan_bulan_berjalan(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 95,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Koreksi',
            'jumlah_poin' => -15,
        ]);
        AktivitasPemilahan::factory()->count(19)->terverifikasi()->create([
            'id_pengguna' => $pengguna->id_pengguna,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('+95')
                ->assertSee('−15')
                ->assertSee('19');
        });
    }

    public function test_tc_17_04_grafik_poin_masuk_delapan_minggu(): void
    {
        $pengguna = $this->pengguna();
        $awalMinggu = now()->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        foreach ([10, 20, 0, 40, 0, 60, 0, 80] as $offset => $poin) {
            if ($poin === 0) {
                continue;
            }
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'jenis' => 'Perolehan',
                'jumlah_poin' => $poin,
                'tanggal' => $awalMinggu->copy()->addWeeks($offset)->addDay(),
            ]);
        }

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Delapan minggu terakhir')
                ->assertPresent('div[title="10 poin"]')
                ->assertPresent('div[title="20 poin"]')
                ->assertPresent('div[title="40 poin"]')
                ->assertPresent('div[title="60 poin"]')
                ->assertPresent('div[title="80 poin"]');
        });
    }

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

    public function test_tc_17_06_aktivitas_terverifikasi_rule_explisit_menambah_saldo(): void
    {
        $pengguna = $this->pengguna();
        $admin = Pengguna::factory()->admin()->create();
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
        AturanReward::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'jenis_aturan' => 'Penambahan',
            'poin_per_satuan' => 5,
            'satuan' => 'per item',
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'status' => 'aktif',
        ]);
        $aktivitas = AktivitasPemilahan::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_kategori' => $kategori->id_kategori,
            'jumlah' => 5,
        ]);
        VerifikasiSampah::factory()->ragu()->create(['id_aktivitas' => $aktivitas->id_aktivitas]);

        $this->browse(function (Browser $browser) use ($admin, $aktivitas, $pengguna): void {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi/'.$aktivitas->id_aktivitas)
                ->press('Setujui');

            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('25')
                ->assertSee('Poin Saya');
        });
    }

    public function test_tc_17_07_panel_hanya_menampilkan_aturan_reward_aktif(): void
    {
        $pengguna = $this->pengguna();
        AturanReward::factory()->create([
            'kode_aturan' => 'RWD-DUSK-A',
            'nama_aturan' => 'Aturan reward aktif Dusk',
            'jenis_aturan' => 'Penambahan',
            'status' => 'aktif',
            'berlaku_mulai' => today()->subDay(),
        ]);
        AturanReward::factory()->create([
            'kode_aturan' => 'RWD-DUSK-N',
            'nama_aturan' => 'Aturan reward nonaktif Dusk',
            'jenis_aturan' => 'Penambahan',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Aturan reward aktif Dusk')
                ->assertDontSee('Aturan reward nonaktif Dusk');
        });
    }

    public function test_tc_17_08_user_baru_tanpa_transaksi(): void
    {
        $pengguna = $this->pengguna();

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('0')
                ->assertSee('Belum ada poin');
        });
    }

    public function test_tc_17_09_gagal_memuat_data_dan_muat_ulang(): void
    {
        $pengguna = $this->pengguna();
        Schema::rename('transaksi_poin', 'transaksi_poin_dusk_missing');

        try {
            $this->browse(function (Browser $browser) use ($pengguna): void {
                $browser->loginAs($pengguna)
                    ->visit('/poin')
                    ->assertSee('Saldo poin belum dapat dimuat');

                Schema::rename('transaksi_poin_dusk_missing', 'transaksi_poin');
                $browser->clickLink('Muat Ulang')
                    ->assertSee('Poin Saya');
            });
        } finally {
            if (Schema::hasTable('transaksi_poin_dusk_missing') && ! Schema::hasTable('transaksi_poin')) {
                Schema::rename('transaksi_poin_dusk_missing', 'transaksi_poin');
            }
        }
    }

    public function test_tc_17_10_pengguna_tidak_dapat_melihat_saldo_user_lain(): void
    {
        $penggunaA = $this->pengguna();
        $penggunaB = Pengguna::factory()->create();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $penggunaA->id_pengguna,
            'jumlah_poin' => 100,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $penggunaB->id_pengguna,
            'jumlah_poin' => 999,
        ]);

        $this->browse(function (Browser $browser) use ($penggunaA): void {
            $browser->loginAs($penggunaA)
                ->visit('/poin')
                ->assertSee('100')
                ->assertDontSee('999');
        });
    }

    public function test_tc_17_11_akses_tanpa_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/poin')->assertPathIs('/login');
        });
    }

    public function test_tc_17_12_saldo_konsisten_dengan_riwayat_dan_chip_header(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 100,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Koreksi',
            'jumlah_poin' => -15,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('85')
                ->assertSee('85 poin');

            $browser->visit('/transaksi')
                ->assertSee('85')
                ->assertSee('Saldo Poin');
        });
    }

    public function test_tc_17_13_rule_nonaktif_tidak_digunakan(): void
    {
        $pengguna = $this->pengguna();
        AturanReward::factory()->create([
            'nama_aturan' => 'Rule nonaktif TC 17-13',
            'jenis_aturan' => 'Penambahan',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('0')
                ->assertDontSee('Rule nonaktif TC 17-13');
        });
    }

    public function test_tc_17_14_rule_pengurangan_aktif_tidak_muncul_sebagai_cara_mendapatkan_poin(): void
    {
        $pengguna = $this->pengguna();
        AturanReward::factory()->create([
            'nama_aturan' => 'Penambahan aktif TC 17-14',
            'jenis_aturan' => 'Penambahan',
            'status' => 'aktif',
        ]);
        AturanReward::factory()->create([
            'nama_aturan' => 'Pengurangan aktif TC 17-14',
            'jenis_aturan' => 'Pengurangan',
            'status' => 'aktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Penambahan aktif TC 17-14')
                ->assertDontSee('Pengurangan aktif TC 17-14');
        });
    }

    public function test_tc_17_15_perubahan_rule_tidak_mengubah_transaksi_saldo_lama(): void
    {
        $pengguna = $this->pengguna();
        $rule = AturanReward::factory()->create([
            'nama_aturan' => 'Rule lama TC 17-15',
            'jenis_aturan' => 'Penambahan',
            'poin_per_satuan' => 5,
            'status' => 'aktif',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_aturan' => $rule->id_aturan,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 25,
        ]);

        $rule->update(['status' => 'nonaktif', 'poin_per_satuan' => 10]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('25')
                ->assertSee('Poin Saya');
        });
    }

    public function test_tc_17_16_aktivitas_ditolak_tidak_menambah_saldo(): void
    {
        $pengguna = $this->pengguna();
        AktivitasPemilahan::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'status_verifikasi' => AktivitasPemilahan::DITOLAK,
            'poin_diperoleh' => 0,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('0')
                ->assertSee('Belum ada poin');
        });
    }

    public function test_tc_17_17_koreksi_sah_memengaruhi_saldo(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 100,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Koreksi',
            'jumlah_poin' => -15,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('85')
                ->assertSee('−15')
                ->assertSee('Poin Saya');
        });
    }
}
