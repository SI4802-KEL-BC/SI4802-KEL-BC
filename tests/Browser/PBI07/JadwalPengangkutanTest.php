<?php

namespace Tests\Browser\PBI07;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-30 · PBI-7 CRUD Jadwal Pengangkutan Sampah — test browser (Chrome).
 * Method test_tc_jdw_xx mengikuti test case di dokumen. TC lain diuji lengkap di tests/Feature/PBI07.
 */
class JadwalPengangkutanTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-JDW-01 · Admin membuka menu Kelola Jadwal dari sidebar → halaman/tabel jadwal tampil. */
    public function test_tc_jdw_01_admin_membuka_kelola_jadwal_dari_sidebar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/verifikasi')
                ->clickLink('Kelola Jadwal')
                ->waitForLocation('/admin/jadwal-pengangkutan')
                ->assertSee('Jadwal Pengangkutan')
                ->assertSee('Belum ada jadwal');
        });
    }

    /** TC-JDW-07 · User biasa membuka menu kelola jadwal → 403. */
    public function test_tc_jdw_07_non_admin_mengakses_menu_kelola_jadwal(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/admin/jadwal-pengangkutan')
                ->assertSee('403');
        });
    }
}
