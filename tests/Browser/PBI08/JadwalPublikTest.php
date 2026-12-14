<?php

namespace Tests\Browser\PBI08;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-31 · PBI-8 Melihat Jadwal Pengangkutan Sampah — test browser (Chrome).
 * Method test_tc_ljd_xx mengikuti test case di dokumen. TC lain diuji lengkap di tests/Feature/PBI08.
 */
class JadwalPublikTest extends DuskTestCase
{
    use DatabaseTruncation;

    /** TC-LJD-04 · Menu Jadwal dari beranda saat belum ada jadwal → pesan jadwal kosong. */
    public function test_tc_ljd_04_jadwal_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickLink('Jadwal')
                ->waitForLocation('/jadwal-pengangkutan')
                ->assertSee('Jadwal Pengangkutan')
                ->assertSee('Tidak ada jadwal');
        });
    }
}
