<?php

namespace Tests\Browser\PBI18;

use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/** SCRUM-41 · PBI-18 Melihat Riwayat Transaksi Reward Point — test browser. */
class RiwayatPoinTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-18-01 · Pengguna melihat ringkasan dan transaksi miliknya, bukan transaksi pengguna lain. */
    public function test_tc_18_01_ringkasan_dan_transaksi_milik_sendiri(): void
    {
        $pengguna = $this->pengguna();
        $transaksi = TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 100,
            'keterangan' => 'Poin dari aktivitas saya',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Penukaran',
            'jumlah_poin' => 30,
            'keterangan' => 'Penukaran saya',
        ]);
        $transaksiRahasia = TransaksiPoin::factory()->create([
            'jenis' => 'Perolehan',
            'jumlah_poin' => 500,
            'keterangan' => 'Transaksi rahasia pengguna lain',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna, $transaksi): void {
            $browser->loginAs($pengguna)
                ->visit('/transaksi')
                ->assertSee('Riwayat Poin')
                ->assertSee('Saldo poin')
                ->assertSee('70')
                ->assertSee('Total diperoleh')
                ->assertSee('100')
                ->assertSee('Total digunakan')
                ->assertSee('30')
                ->assertSee($transaksi->keterangan)
                ->assertSee('Penukaran saya')
                ->assertDontSee('Transaksi rahasia pengguna lain');
        });
    }

    /** TC-18-02 · Filter tanggal dan jenis hanya menampilkan transaksi yang sesuai. */
    public function test_tc_18_02_filter_tanggal_dan_jenis_transaksi(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-15 12:00:00',
            'jenis' => 'Perolehan',
            'keterangan' => 'Perolehan Oktober',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-09-30 12:00:00',
            'jenis' => 'Perolehan',
            'keterangan' => 'Perolehan September',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-20 12:00:00',
            'jenis' => 'Penukaran',
            'keterangan' => 'Penukaran Oktober',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/transaksi')
                ->script("document.querySelector('input[name=dari]').value = '2026-10-01'; document.querySelector('input[name=sampai]').value = '2026-10-31';");

            $browser->select('jenis', 'Perolehan')
                ->waitForReload(fn (Browser $page) => $page->press('Terapkan'))
                ->assertQueryStringHas('dari', '2026-10-01')
                ->assertQueryStringHas('sampai', '2026-10-31')
                ->assertQueryStringHas('jenis', 'Perolehan')
                ->assertSee('Perolehan Oktober')
                ->assertDontSee('Perolehan September')
                ->assertDontSee('Penukaran Oktober')
                ->assertSee('Reset');
        });
    }

    /** TC-18-03 · Reset menghapus filter dan kembali menampilkan transaksi. */
    public function test_tc_18_03_reset_filter(): void
    {
        $pengguna = $this->pengguna();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-15 12:00:00',
            'keterangan' => 'Transaksi Oktober',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)
                ->visit('/transaksi?dari=2026-11-01')
                ->assertSee('Belum ada transaksi poin')
                ->clickLink('Reset')
                ->waitForLocation('/transaksi')
                ->assertSee('Transaksi Oktober')
                ->assertDontSee('Belum ada transaksi poin');
        });
    }

    /** TC-18-04 · Transaksi melebihi 10 item dapat dibuka melalui pagination. */
    public function test_tc_18_04_pagination_transaksi(): void
    {
        $pengguna = $this->pengguna();
        foreach (range(1, 11) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tanggal' => now()->subMinutes($nomor),
                'keterangan' => 'Transaksi Dusk '.$nomor,
            ]);
        }

        $this->browse(function (Browser $browser) use ($pengguna): void {
            $browser->loginAs($pengguna)->visit('/transaksi');
            $this->assertSame(10, (int) $browser->script("return document.querySelectorAll('table tbody tr').length;")[0]);

            $browser->click('a[aria-label="Go to page 2"]')
                ->waitForLocation('/transaksi')
                ->assertQueryStringHas('page', '2')
                ->assertSee('Transaksi Dusk 11');
            $this->assertSame(1, (int) $browser->script("return document.querySelectorAll('table tbody tr').length;")[0]);
        });
    }

    /** TC-18-05 · Pengguna tanpa transaksi melihat keadaan kosong. */
    public function test_tc_18_05_riwayat_kosong(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->loginAs($this->pengguna())
                ->visit('/transaksi')
                ->assertSee('Belum ada transaksi poin')
                ->assertSee('Transaksi poin dari aktivitas dan penukaran akan muncul di sini.');
        });
    }

    /** TC-18-06 · Pengunjung tanpa login diarahkan ke halaman login. */
    public function test_tc_18_06_akses_tanpa_login(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/transaksi')->assertPathIs('/login');
        });
    }
}
