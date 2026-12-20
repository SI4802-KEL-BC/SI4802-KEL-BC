<?php

namespace Tests\Browser\PBI07;

use App\Models\Category;
use App\Models\Location;
use App\Models\Schedule;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-30 · PBI-7 CRUD Jadwal Pengangkutan Sampah — test browser (Chrome).
 * Menguji alur pengelolaan jadwal langsung melalui browser.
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

    /** TC-JDW-02 · Admin mengisi form jadwal valid dan menyimpan jadwal aktif. */
    public function test_tc_jdw_02_admin_menambahkan_jadwal_dengan_data_valid(): void
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();

        $this->browse(function (Browser $browser) use ($category, $location) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule');

            $this->isiFormJadwal($browser, $category->id_kategori, $location->id_lokasi);

            $browser->press('Simpan Jadwal')
                ->waitForText('Jadwal sudah berhasil disimpan')
                ->assertSee('Organik')
                ->assertSee('Kantin TULT - A2')
                ->assertSee('07:00')
                ->assertSee('Aktif');
        });

        $this->assertDatabaseHas('jadwal_pengangkutan', [
            'id_kategori' => $category->id_kategori,
            'status' => 'aktif',
            'hari' => 'senin',
            'jam_angkut' => '07:00:00',
        ]);
    }

    /** TC-JDW-03 · Kategori kosong ditolak dan lokasi kosong menampilkan validasi form. */
    public function test_tc_jdw_03_form_menolak_data_wajib_kosong(): void
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule')
                ->check('semua-area')
                ->script("document.getElementById('id_kategori').removeAttribute('required')");

            $this->isiFormJadwal($browser, null, null);

            $browser->press('Simpan Jadwal')
                ->waitForText('Kategori wajib diisi.')
                ->assertSee('Tambah Jadwal');

            $browser->click('#add-schedule');
            $this->isiFormJadwal($browser, $category->id_kategori, null);
            $browser->press('Simpan Jadwal');

            $this->assertSame(
                'Pilih setidaknya satu lokasi atau pilih Semua area.',
                $browser->script("return document.getElementById('id_lokasi').validationMessage")[0],
            );
        });

        $this->assertDatabaseCount('jadwal_pengangkutan', 0);
    }

    /** TC-JDW-04 · Hari dan jam yang tidak valid ditolak oleh validasi jadwal. */
    public function test_tc_jdw_04_hari_dan_jam_tidak_valid_ditolak(): void
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();

        $this->browse(function (Browser $browser) use ($category, $location) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule');

            $this->isiFormJadwal($browser, $category->id_kategori, $location->id_lokasi);
            $browser->script("const hari = document.getElementById('hari'); hari.add(new Option('Funday', 'Funday'));");
            $browser->select('hari', 'Funday')
                ->press('Simpan Jadwal')
                ->waitForText('Hari tidak valid.');

            $browser->select('hari', 'senin')
                ->script("document.getElementById('jam_angkut').type = 'text'");
            $browser->type('jam_angkut', '25:00')
                ->press('Simpan Jadwal')
                ->waitForText('Jam tidak valid. Gunakan format JJ:MM (00:00–23:59).');
        });

        $this->assertDatabaseCount('jadwal_pengangkutan', 0);
    }

    /** TC-JDW-05 · Admin mengubah jam angkut melalui tombol Edit. */
    public function test_tc_jdw_05_admin_mengubah_jadwal_dengan_data_valid(): void
    {
        $schedule = $this->jadwalTersimpan();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('.edit-schedule')
                ->waitForText('Edit Jadwal')
                ->assertInputValue('berlaku_mulai', '2026-11-16')
                ->type('jam_angkut', '08:00')
                ->press('Simpan Jadwal')
                ->waitForText('Jadwal sudah berhasil disimpan')
                ->assertSee('08:00');
        });

        $this->assertSame('08:00:00', $schedule->fresh()->jam_angkut);
        $this->assertDatabaseCount('jadwal_pengangkutan', 1);
    }

    /** TC-JDW-06 · Admin mengonfirmasi penonaktifan tanpa menghapus jadwal. */
    public function test_tc_jdw_06_admin_menonaktifkan_jadwal_dengan_konfirmasi(): void
    {
        $schedule = $this->jadwalTersimpan();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('.actions .text-action.danger')
                ->waitForDialog()
                ->assertDialogOpened('Yakin ingin menonaktifkan jadwal ini?')
                ->acceptDialog()
                ->waitForText('Jadwal berhasil dinonaktifkan.')
                ->assertSee('Nonaktif');
        });

        $this->assertSame('nonaktif', $schedule->fresh()->status);
        $this->assertModelExists($schedule);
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

    /**
     * @return array{category: Category, location: Location}
     */
    private function pilihanJadwal(): array
    {
        $category = Category::create([
            'nama_kategori' => 'Organik',
            'kode' => 'ORG',
            'warna_label' => '#2F855A',
            'status' => 'aktif',
        ]);
        $location = Location::create([
            'nama_lokasi' => 'Kantin TULT - A2',
            'kode_titik' => 'A2',
            'area' => 'Kantin TULT',
            'kode_perangkat' => 'PRK-A2',
            'status' => 'aktif',
        ]);

        return compact('category', 'location');
    }

    private function isiFormJadwal(Browser $browser, ?int $categoryId, ?int $locationId): void
    {
        if ($categoryId !== null) {
            $browser->select('id_kategori', (string) $categoryId);
        }

        if ($locationId !== null) {
            $browser->select('id_lokasi[]', [(string) $locationId]);
        }

        $browser->select('hari', 'senin')
            ->type('berlaku_mulai', '2026-11-16')
            ->type('jam_buang_mulai', '05:00')
            ->type('jam_buang_selesai', '06:30')
            ->type('jam_angkut', '07:00')
            ->type('catatan', 'Angkut sebelum kelas pagi');
    }

    private function jadwalTersimpan(): Schedule
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();
        $schedule = Schedule::create([
            'id_kategori' => $category->id_kategori,
            'pola' => 'mingguan',
            'hari' => 'senin',
            'berlaku_mulai' => '2026-11-16',
            'jam_buang_mulai' => '05:00',
            'jam_buang_selesai' => '06:30',
            'jam_angkut' => '07:00',
            'catatan' => 'Angkut sebelum kelas pagi',
            'status' => 'aktif',
        ]);
        $schedule->locations()->attach($location->id_lokasi);

        return $schedule;
    }
}
