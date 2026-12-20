<?php

namespace Tests\Browser\PBI08;

use App\Models\Category;
use App\Models\Location;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-31 PBI-8 Melihat Jadwal Pengangkutan Sampah: test browser.
 * Menguji jadwal publik melalui browser mengikuti skenario PBI08.
 */
class JadwalPublikTest extends DuskTestCase
{
    use DatabaseTruncation;

    /** TC-LJD-01: Menampilkan seluruh jadwal pengangkutan aktif. */
    public function test_tc_ljd_01_menampilkan_seluruh_jadwal_pengangkutan_aktif(): void
    {
        $category = $this->kategori('Organik');
        $inactiveCategory = $this->kategori('Nonaktif', 'nonaktif');
        $location = $this->lokasi('Kantin TULT A1');
        $this->jadwal($category, $location);
        $this->jadwal($category, $location, ['jam_angkut' => '22:00:00']);
        $this->jadwal($category, $location, ['jam_angkut' => '23:00:00']);
        $this->jadwal($inactiveCategory, $location);

        $this->browse(function (Browser $browser) use ($location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$this->tanggal().'&lokasi='.$location->id_lokasi)
                ->assertSee('Jadwal Pengangkutan')
                ->assertDontSee('Nonaktif');

            $rows = $browser->script("return document.querySelector('.table-card tbody').innerText")[0];
            $this->assertStringContainsString('3 titik pengangkutan', $browser->text('.table-title p'));
            $this->assertStringContainsString('Kantin TULT', $rows);
            $this->assertStringContainsString('A1', $rows);
            $this->assertStringNotContainsString('D1', $rows);
        });
    }

    /** TC-LJD-02: Memfilter jadwal berdasarkan tanggal. */
    public function test_tc_ljd_02_memfilter_jadwal_berdasarkan_tanggal(): void
    {
        $today = $this->tanggal();
        $tomorrow = $this->tanggal(1);
        $location = $this->lokasi('Kantin TULT A1');
        $this->jadwal($this->kategori('Organik'), $location, [
            'berlaku_mulai' => $today,
        ]);
        $this->jadwal($this->kategori('Kertas'), $location, [
            'berlaku_mulai' => $tomorrow,
        ]);

        $this->browse(function (Browser $browser) use ($today, $tomorrow, $location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$today.'&lokasi='.$location->id_lokasi)
                ->assertSee('Organik')
                ->waitForReload(function (Browser $browser) use ($tomorrow) {
                    $browser->click('.day-card[href*="tanggal='.$tomorrow.'"]');
                })
                ->assertSee('Jadwal per Area');

            $rows = $browser->script("return document.querySelector('.table-card tbody').innerText")[0];
            $this->assertStringContainsString('Kertas', $rows);
            $this->assertStringNotContainsString('Organik', $rows);
        });
    }

    /** TC-LJD-03: Memfilter jadwal berdasarkan lokasi. */
    public function test_tc_ljd_03_memfilter_jadwal_berdasarkan_lokasi(): void
    {
        $category = $this->kategori('Organik');
        $firstLocation = $this->lokasi('Kantin TULT A1');
        $secondLocation = $this->lokasi('Kantin TULT A2');
        $this->jadwal($category, $firstLocation);
        $this->jadwal($category, $secondLocation);
        $this->jadwal($category, null, ['semua_area' => true]);

        $this->browse(function (Browser $browser) use ($secondLocation) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$this->tanggal())
                ->select('lokasi', (string) $secondLocation->id_lokasi)
                ->waitForReload(function (Browser $browser) {
                    $browser->press('Terapkan Filter');
                });

            $rows = $browser->script("return document.querySelector('.table-card tbody').innerText")[0];
            $this->assertStringContainsString('A2', $rows);
            $this->assertStringContainsString('Semua area', $rows);
            $this->assertStringNotContainsString('A1', $rows);
        });
    }

    /** TC-LJD-04: Jadwal untuk periode yang dipilih tidak ditemukan. */
    public function test_tc_ljd_04_jadwal_untuk_periode_yang_dipilih_tidak_ditemukan(): void
    {
        $location = $this->lokasi('Kantin TULT A1');

        $this->browse(function (Browser $browser) use ($location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$this->tanggal().'&lokasi='.$location->id_lokasi)
                ->assertSee('Jadwal Pengangkutan')
                ->assertSee('Jadwal belum tersedia');
        });
    }

    /** TC-LJD-05: Gagal memuat data jadwal. */
    public function test_tc_ljd_05_gagal_memuat_data_jadwal(): void
    {
        $location = $this->lokasi('Kantin TULT A1');
        Schema::drop('jadwal_lokasi');

        try {
            $this->browse(function (Browser $browser) use ($location) {
                $browser->visit('/jadwal-pengangkutan?lokasi='.$location->id_lokasi)
                    ->assertSee('Jadwal belum dapat dimuat')
                    ->assertSee('Muat ulang jadwal')
                    ->assertPresent('a[href="'.url('/jadwal-pengangkutan').'"]');
            });
        } finally {
            Schema::create('jadwal_lokasi', function (Blueprint $table): void {
                $table->foreignId('id_jadwal')
                    ->constrained('jadwal_pengangkutan', 'id_jadwal')
                    ->cascadeOnDelete();
                $table->foreignId('id_lokasi')
                    ->constrained('lokasi_tempat_sampah', 'id_lokasi')
                    ->restrictOnDelete();
                $table->primary(['id_jadwal', 'id_lokasi']);
            });
        }
    }

    private function tanggal(int $offset = 0): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->addDays($offset)->toDateString();
    }

    private function kategori(string $nama, string $status = 'aktif'): Category
    {
        return Category::create([
            'nama' => $nama,
            'warna' => '#2F855A',
            'status' => $status,
            'kode' => strtoupper(substr(hash('sha256', $nama), 0, 10)),
        ]);
    }

    private function lokasi(string $nama, string $status = 'aktif'): Location
    {
        $code = strtoupper(substr(hash('sha256', $nama), 0, 10));

        return Location::create([
            'nama' => $nama,
            'kode_titik' => $code,
            'area' => 'Kampus',
            'kode_perangkat' => 'test-'.strtolower($code),
            'status' => $status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function jadwal(Category $category, ?Location $location, array $overrides = []): Schedule
    {
        $schedule = Schedule::create(array_replace([
            'id_kategori' => $category->id_kategori,
            'pola' => 'sekali',
            'interval_hari' => null,
            'hari_ke' => null,
            'hari' => null,
            'berlaku_mulai' => $this->tanggal(),
            'berlaku_sampai' => null,
            'jam_buang_mulai' => '05:00:00',
            'jam_buang_selesai' => '06:30:00',
            'jam_angkut' => '23:59:00',
            'catatan' => null,
            'kirim_pengingat' => true,
            'semua_area' => false,
            'status' => 'aktif',
        ], $overrides));

        if ($location !== null && ! $schedule->semua_area) {
            $schedule->locations()->attach($location->id_lokasi);
        }

        return $schedule;
    }
}
