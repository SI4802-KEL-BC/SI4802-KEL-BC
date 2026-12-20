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
 * SCRUM-30 PBI-7 CRUD Jadwal Pengangkutan Sampah: test browser.
 * Menguji alur pengelolaan jadwal langsung melalui browser.
 */
class JadwalPengangkutanTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-JDW-01: Menampilkan daftar jadwal pengangkutan. */
    public function test_tc_jdw_01_menampilkan_daftar_jadwal_pengangkutan(): void
    {
        $this->jadwalTersimpan();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/verifikasi')
                ->clickLink('Kelola Jadwal')
                ->waitForLocation('/admin/jadwal-pengangkutan')
                ->assertSee('Jadwal Pengangkutan')
                ->assertSee('Organik')
                ->assertSee('Kantin TULT - A2')
                ->assertSee('07:00')
                ->assertSee('Aktif');
        });
    }

    /** TC-JDW-02: Menambah jadwal dengan data valid. */
    public function test_tc_jdw_02_menambah_jadwal_dengan_data_valid(): void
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
        ]);
        $jadwal = Schedule::query()->where('id_kategori', $category->id_kategori)->firstOrFail();
        $this->assertStringStartsWith('07:00', $jadwal->jam_angkut);
    }

    /** TC-JDW-03: Menambah jadwal dengan field kosong. */
    public function test_tc_jdw_03_menambah_jadwal_dengan_field_kosong(): void
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule')
                ->check('#semua-area')
                ->script("document.getElementById('id_kategori').removeAttribute('required')");

            $this->isiFormJadwal($browser, null, null);

            $browser->press('Simpan Jadwal')
                ->waitForText('Kategori wajib diisi.')
                ->assertSee('Tambah Jadwal');

            $browser->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule');
            $this->isiFormJadwal($browser, $category->id_kategori, null);
            $browser->press('Simpan Jadwal');

            $this->assertSame(
                'Pilih setidaknya satu lokasi atau pilih Semua area.',
                $browser->script("return document.getElementById('id_lokasi').validationMessage")[0],
            );
        });

        $this->assertDatabaseCount('jadwal_pengangkutan', 0);
    }

    /** TC-JDW-04: Menambah jadwal dengan hari/jam tidak valid. */
    public function test_tc_jdw_04_menambah_jadwal_dengan_hari_jam_tidak_valid(): void
    {
        ['category' => $category, 'location' => $location] = $this->pilihanJadwal();

        $this->browse(function (Browser $browser) use ($category, $location) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('#add-schedule');

            $this->isiFormJadwal($browser, $category->id_kategori, $location->id_lokasi);
            $browser->script("document.getElementById('jam_angkut').type = 'text'");
            $browser->type('jam_angkut', '25:00')
                ->press('Simpan Jadwal')
                ->waitForText('Jam tidak valid. Gunakan format JJ:MM (00:00'."\u{2013}".'23:59).');
        });

        $this->assertDatabaseCount('jadwal_pengangkutan', 0);
    }

    /** TC-JDW-05: Mengubah jadwal dengan data valid. */
    public function test_tc_jdw_05_mengubah_jadwal_dengan_data_valid(): void
    {
        $schedule = $this->jadwalTersimpan();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan')
                ->click('.edit-schedule')
                ->waitForText('Edit Jadwal')
                ->assertInputValue('berlaku_mulai', '2026-11-16')
                ->type('jam_angkut', '08:00');

            $browser->script("document.querySelector('#schedule-form button[type=submit]').scrollIntoView({ block: 'center' });");
            $browser->press('Simpan Jadwal')
                ->waitForText('Jadwal sudah berhasil disimpan')
                ->assertSee('08:00');
        });

        $this->assertStringStartsWith('08:00', $schedule->fresh()->jam_angkut);
        $this->assertDatabaseCount('jadwal_pengangkutan', 1);
    }

    /** TC-JDW-06: Menonaktifkan jadwal dengan konfirmasi. */
    public function test_tc_jdw_06_menonaktifkan_jadwal_dengan_konfirmasi(): void
    {
        $schedule = $this->jadwalTersimpan();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin())
                ->visit('/admin/jadwal-pengangkutan');

            $browser->script("document.querySelector('.actions .text-action.danger').scrollIntoView({ block: 'center' });");
            $browser->click('.actions .text-action.danger')
                ->waitForDialog()
                ->assertDialogOpened('Yakin ingin menonaktifkan jadwal ini?')
                ->acceptDialog()
                ->waitForText('Jadwal berhasil dinonaktifkan.')
                ->assertSee('Nonaktif');
        });

        $this->assertSame('nonaktif', $schedule->fresh()->status);
        $this->assertModelExists($schedule);
    }

    /** TC-JDW-07: Non-admin mengakses menu kelola jadwal. */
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

        $browser->select('hari', 'senin');
        $browser->script("const dateInput = document.getElementById('berlaku_mulai'); dateInput.value = '2026-11-16'; dateInput.dispatchEvent(new Event('input', { bubbles: true })); dateInput.dispatchEvent(new Event('change', { bubbles: true }));");

        $browser->type('jam_buang_mulai', '05:00')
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
