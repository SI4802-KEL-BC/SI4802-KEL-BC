<?php

namespace Tests\Browser\PBI17;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

class PoinSayaTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    public function test_pengunjung_tanpa_login_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/poin')
                ->assertPathIs('/login')
                ->assertSee('Masuk');
        });
    }

    public function test_pengguna_melihat_saldo_dan_ringkasan_poin_miliknya_saja(): void
    {
        $pengguna = $this->pengguna();
        $orangLain = $this->pengguna(['nama_lengkap' => 'Pengguna Lain Dusk']);
        $tanggalPerolehan = now()->startOfMonth()
            ->addDays(min(2, now()->day - 1))
            ->setTime(0, 1);

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => $tanggalPerolehan,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 100,
            'keterangan' => 'Perolehan bulan ini',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => $tanggalPerolehan->copy()->addHour(),
            'jenis' => 'Koreksi',
            'jumlah_poin' => -25,
            'keterangan' => 'Koreksi bulan ini',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => now()->subMonth()->startOfMonth()->addDays(2)->setTime(10, 0),
            'jenis' => 'Perolehan',
            'jumlah_poin' => 50,
            'keterangan' => 'Perolehan bulan lalu',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $orangLain->id_pengguna,
            'jumlah_poin' => 500,
            'keterangan' => 'Transaksi pengguna lain',
        ]);
        $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);
        $this->aktivitas($pengguna, AktivitasPemilahan::MENUNGGU);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSeeIn('header.sticky', '135 poin')
                ->assertSee('Saldo reward point')
                ->assertSee('135')
                ->assertSeeIn('section[aria-label="Ringkasan bulan berjalan"]', '+110')
                ->assertSeeIn('section[aria-label="Ringkasan bulan berjalan"]', '−25')
                ->assertSeeIn('section[aria-label="Ringkasan bulan berjalan"] article:nth-child(3) p:last-child', '1')
                ->assertSee('Aktivitas terverifikasi')
                ->assertSee('Poin masuk per minggu')
                ->assertSee('Delapan minggu terakhir')
                ->assertDontSee('500')
                ->assertDontSee('Transaksi pengguna lain')
                ->assertSee('Perolehan bulan lalu');
        });
    }

    public function test_pengguna_melihat_empat_transaksi_terbaru_dan_aturan_reward_yang_berlaku(): void
    {
        $pengguna = $this->pengguna();

        foreach (range(1, 5) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tanggal' => now()->subDays($nomor)->setTime(12, 0),
                'jenis' => 'Perolehan',
                'jumlah_poin' => $nomor * 10,
                'keterangan' => 'Transaksi Dusk '.$nomor,
            ]);
        }

        AturanReward::factory()->create([
            'nama_aturan' => 'Reward aktif untuk Dusk',
            'status' => 'aktif',
            'berlaku_mulai' => today()->subDay(),
        ]);
        AturanReward::factory()->create([
            'nama_aturan' => 'Reward yang belum berlaku Dusk',
            'status' => 'aktif',
            'berlaku_mulai' => today()->addDay(),
        ]);
        AturanReward::factory()->create([
            'nama_aturan' => 'Reward nonaktif Dusk',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/poin')
                ->assertSee('Transaksi Dusk 1')
                ->assertSee('Transaksi Dusk 2')
                ->assertSee('Transaksi Dusk 3')
                ->assertSee('Transaksi Dusk 4')
                ->assertDontSee('Transaksi Dusk 5')
                ->assertSee('Reward aktif untuk Dusk')
                ->assertDontSee('Reward yang belum berlaku Dusk')
                ->assertDontSee('Reward nonaktif Dusk');
        });
    }

    public function test_tautan_poin_saya_di_sidebar_membuka_halaman_poin(): void
    {
        $pengguna = $this->pengguna();

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas')
                ->clickLink('Poin Saya')
                ->waitForLocation('/poin')
                ->assertSee('Saldo reward point');
        });
    }
}
