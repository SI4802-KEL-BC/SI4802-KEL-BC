<?php

namespace Tests\Browser\PBI04;

use App\Models\KategoriSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-27 · PBI-4 CRUD Kategori Sampah — test browser (Chrome).
 * Method test_tc_kat_xx mengikuti test case di dokumen (TC-KAT-01 s.d. TC-KAT-05); sisanya uji tambahan.
 */
class KategoriCrudTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** Jeda antar langkah (ms), dari DUSK_JEDA di .env.dusk.local. Isi 0 agar cepat lagi. */
    private function jeda(): int
    {
        return (int) env('DUSK_JEDA', 1000);
    }

    public function test_tc_kat_01_admin_melihat_daftar_kategori(): void
    {
        KategoriSampah::create(['nama_kategori' => 'Plastik', 'kode' => 'PLS', 'status' => 'aktif']);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->assertSee('Kelola Kategori Sampah')
                ->assertSee('Plastik')
                ->assertSee('PLS')
                ->pause($this->jeda());
        });
    }

    public function test_tc_kat_02_admin_menambahkan_kategori_dari_form(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->type('nama_kategori', 'Organik')
                ->pause($this->jeda())
                ->type('kode', 'ORG')
                ->pause($this->jeda())
                ->type('deskripsi', 'Sampah mudah terurai')
                ->pause($this->jeda())
                ->type('cara_penanganan', 'Olah menjadi kompos')
                ->pause($this->jeda())
                ->press('Simpan Kategori')
                ->waitForText('Kategori berhasil ditambahkan.')
                ->pause($this->jeda())
                ->assertSee('Organik')
                ->assertSee('ORG');
        });

        $this->assertDatabaseHas('kategori_sampah', ['nama_kategori' => 'Organik', 'kode' => 'ORG', 'status' => 'aktif']);
    }

    public function test_tc_kat_03_form_menampilkan_validasi_data_wajib(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->script("document.querySelector('[name=nama_kategori]').removeAttribute('required'); document.querySelector('[name=kode]').removeAttribute('required');");

            $browser->press('Simpan Kategori')
                ->waitForText('Nama kategori wajib diisi')
                ->pause($this->jeda())
                ->assertSee('Kode kategori wajib diisi')
                ->pause($this->jeda());
        });
    }

    public function test_tc_kat_04_admin_mengubah_kategori_dari_tombol_edit(): void
    {
        KategoriSampah::create([
            'nama_kategori' => 'Kertas',
            'kode' => 'KRT',
            'deskripsi' => 'Deskripsi lama',
            'status' => 'nonaktif',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->with('tbody tr:nth-child(1)', function (Browser $row) {
                    $row->press('Edit');
                })
                ->waitForText('Edit Kategori: Kertas')
                ->pause($this->jeda())
                ->type('nama_kategori', 'Kertas dan Kardus')
                ->pause($this->jeda())
                ->type('deskripsi', 'Kertas bersih dan kering')
                ->pause($this->jeda())
                ->press('Simpan Kategori')
                ->waitForText('Kategori berhasil diperbarui.')
                ->pause($this->jeda())
                ->assertSee('Kertas dan Kardus');
        });

        $this->assertDatabaseHas('kategori_sampah', [
            'kode' => 'KRT',
            'nama_kategori' => 'Kertas dan Kardus',
            'deskripsi' => 'Kertas bersih dan kering',
            'status' => 'nonaktif',
        ]);
    }

    public function test_tc_kat_05_admin_menonaktifkan_kategori_dengan_konfirmasi(): void
    {
        KategoriSampah::create(['nama_kategori' => 'Logam', 'kode' => 'LOG', 'status' => 'aktif']);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->with('tbody tr:nth-child(1)', function (Browser $row) {
                    $row->press('Nonaktifkan');
                })
                // Konfirmasi memakai modal di halaman, bukan dialog bawaan browser.
                ->waitForText('Apakah kamu yakin ingin menonaktifkan kategori ini?')
                ->pause($this->jeda())
                ->press('Ya, Nonaktifkan')
                ->waitForText('Status kategori berhasil diperbarui.')
                ->pause($this->jeda())
                ->assertSee('Nonaktif');
        });

        $this->assertDatabaseHas('kategori_sampah', ['kode' => 'LOG', 'status' => 'nonaktif']);
    }

    public function test_duplikasi_nama_kategori_ditolak_di_gui(): void
    {
        KategoriSampah::create(['nama_kategori' => 'Plastik', 'kode' => 'PLS', 'status' => 'aktif']);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->type('nama_kategori', 'Plastik')
                ->pause($this->jeda())
                ->type('kode', 'PLS2')
                ->pause($this->jeda())
                ->press('Simpan Kategori')
                ->waitForText('Nama kategori sudah digunakan')
                ->pause($this->jeda());
        });
    }

    public function test_kode_kategori_duplikat_ditolak_di_gui(): void
    {
        KategoriSampah::create(['nama_kategori' => 'Plastik', 'kode' => 'PLS', 'status' => 'aktif']);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->type('nama_kategori', 'Plastik Keras')
                ->pause($this->jeda())
                ->type('kode', 'PLS')
                ->pause($this->jeda())
                ->press('Simpan Kategori')
                ->waitForText('Kode kategori sudah digunakan')
                ->pause($this->jeda());
        });

        $this->assertDatabaseCount('kategori_sampah', 1);
    }

    public function test_user_biasa_tidak_dapat_membuka_halaman_kategori(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/kategori')
                ->pause($this->jeda())
                ->assertPathIs('/login')
                ->loginAs($this->pengguna())
                ->visit('/kategori')
                ->pause($this->jeda())
                ->assertSee('403');
        });
    }
}
