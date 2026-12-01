<?php

namespace Tests\Browser\PBI10;

use App\Models\LokasiTempatSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-33 · PBI-10 CRUD Lokasi Tempat Sampah — test browser (Chrome).
 * Method test_tc_10_xx mengikuti test case di dokumen. TC lain diuji lengkap di tests/Feature/PBI10.
 */
class LokasiTempatSampahTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-10-01 · Admin membuka /admin/lokasi → peta dan tabel menampilkan titik. */
    public function test_tc_10_01_melihat_daftar_dan_peta_lokasi(): void
    {
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($tong) {
            $browser->loginAs($this->admin())
                ->visit('/admin/lokasi')
                ->assertSee('Kelola Lokasi Tempat Sampah')
                ->assertSee($tong->nama_lokasi)
                // Leaflet menggambar penanda untuk titik yang punya koordinat.
                ->waitFor('#peta-daftar .leaflet-interactive');
        });
    }

    /** TC-10-03 · Tambah lokasi dengan koordinat diketik manual → tersimpan dan tampil di daftar. */
    public function test_tc_10_03_tambah_lokasi_dengan_koordinat_manual(): void
    {
        $this->kategoriPlastik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/lokasi')
                ->clickLink('+ Tambah Lokasi')
                ->waitFor('#peta-mini')
                ->type('nama_lokasi', 'Pendopo Dusk')
                ->type('kode_titik', 'PD-1')
                ->type('area', 'Pendopo')
                ->type('latitude', '-6.975500')
                ->type('longitude', '107.630800')
                ->check('kategori[]')
                ->press('Simpan Lokasi')
                ->waitForText('Lokasi berhasil ditambahkan.')
                ->assertSee('Pendopo Dusk');
        });

        $titik = LokasiTempatSampah::where('kode_titik', 'PD-1')->firstOrFail();
        $this->assertSame('aktif', $titik->status);
        $this->assertSame(1, $titik->kategori()->count());
    }

    /** TC-10-13 · Tanpa login → redirect login; user biasa → 403. */
    public function test_tc_10_13_akses_tanpa_login_atau_user_biasa(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/lokasi')
                ->assertPathIs('/login');

            $browser->loginAs($this->pengguna())
                ->visit('/admin/lokasi')
                ->assertSee('403');
        });
    }
}
