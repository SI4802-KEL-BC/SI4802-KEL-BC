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
 * SCRUM-31 · PBI-8 Melihat Jadwal Pengangkutan Sampah — test browser (Chrome).
 * Menguji jadwal publik melalui browser mengikuti skenario PBI08.
 */
class JadwalPublikTest extends DuskTestCase
{
    use DatabaseTruncation;

    /** TC-LJD-01 · Jadwal aktif tampil dan jadwal nonaktif tidak tampil. */
    public function test_tc_ljd_01_menampilkan_jadwal_aktif_saja(): void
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
            $this->assertStringContainsString('Kantin TULT A1', $rows);
            $this->assertStringNotContainsString('D1', $rows);
        });
    }

    /** TC-LJD-02 · Mengganti tanggal menampilkan jadwal untuk tanggal yang dipilih. */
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

    /** TC-LJD-03 · Filter lokasi hanya menampilkan titik terpilih dan jadwal semua area. */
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

    /** TC-LJD-04 · Membuka menu jadwal saat tanggal terpilih kosong menampilkan pesan kosong. */
    public function test_tc_ljd_04_jadwal_tidak_ditemukan(): void
    {
        $location = $this->lokasi('Kantin TULT A1');

        $this->browse(function (Browser $browser) use ($location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$this->tanggal().'&lokasi='.$location->id_lokasi)
                ->assertSee('Jadwal Pengangkutan')
                ->assertSee('Jadwal belum tersedia');
        });
    }

    /** TC-LJD-05 · Kesalahan baca jadwal menampilkan pesan dan tautan pemulihan. */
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

    /** Filter yang tidak valid menampilkan pesan dan tautan untuk memuat ulang. */
    public function test_filter_tidak_valid_menampilkan_pesan_pemulihan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/jadwal-pengangkutan?tanggal=not-a-date')
                ->assertSee('Format tanggal tidak valid')
                ->assertSee('Jadwal belum tersedia')
                ->assertSee('Muat ulang jadwal')
                ->visit('/jadwal-pengangkutan?lokasi=999999')
                ->assertSee('Lokasi tidak tersedia')
                ->assertSee('Muat ulang jadwal');
        });
    }

    /** Jadwal hari ini mengikuti lokasi yang dipilih pada ringkasan jadwal. */
    public function test_ringkasan_hari_ini_mengikuti_lokasi_terpilih(): void
    {
        $category = $this->kategori('Plastik');
        $location = $this->lokasi('Kantin TULT A1');
        $this->jadwal($category, $location, [
            'pola' => 'mingguan',
            'hari' => $this->hari($this->tanggal()),
            'jam_angkut' => '23:59:00',
        ]);

        $this->browse(function (Browser $browser) use ($location) {
            $browser->visit('/jadwal-pengangkutan?lokasi='.$location->id_lokasi)
                ->assertSee('Pengangkutan mulai 23:59 di Kantin TULT A1.');
        });
    }

    /** Kategori dan lokasi nonaktif tidak muncul di jadwal publik. */
    public function test_jadwal_dengan_kategori_atau_lokasi_nonaktif_disembunyikan(): void
    {
        $activeCategory = $this->kategori('Organik');
        $inactiveCategory = $this->kategori('Kategori nonaktif', 'nonaktif');
        $activeLocation = $this->lokasi('Kantin TULT A1');
        $inactiveLocation = $this->lokasi('Gedung Selaru B1', 'nonaktif');
        $this->jadwal($inactiveCategory, $activeLocation);
        $this->jadwal($activeCategory, $inactiveLocation);

        $this->browse(function (Browser $browser) use ($activeLocation) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$this->tanggal().'&lokasi='.$activeLocation->id_lokasi)
                ->assertSee('Jadwal belum tersedia')
                ->assertDontSee('Kategori nonaktif')
                ->assertDontSee('Organik');
        });
    }

    /** Pola siklus dan mingguan tampil pada tanggal yang cocok saja. */
    public function test_jadwal_mingguan_dan_siklus_difilter_berdasarkan_tanggal(): void
    {
        $today = $this->tanggal();
        $tomorrow = $this->tanggal(1);
        $location = $this->lokasi('Kantin TULT A1');
        $this->jadwal($this->kategori('Siklus'), $location, [
            'pola' => 'siklus',
            'interval_hari' => 2,
            'hari_ke' => 1,
            'berlaku_mulai' => $today,
        ]);
        $this->jadwal($this->kategori('Mingguan'), $location, [
            'pola' => 'mingguan',
            'hari' => $this->hari($tomorrow),
            'berlaku_mulai' => $today,
        ]);

        $this->browse(function (Browser $browser) use ($today, $tomorrow, $location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$today.'&lokasi='.$location->id_lokasi);
            $rows = $browser->script("return document.querySelector('.table-card tbody').innerText")[0];
            $this->assertStringContainsString('Siklus', $rows);
            $this->assertStringNotContainsString('Mingguan', $rows);

            $browser->visit('/jadwal-pengangkutan?tanggal='.$tomorrow.'&lokasi='.$location->id_lokasi);
            $rows = $browser->script("return document.querySelector('.table-card tbody').innerText")[0];
            $this->assertStringContainsString('Mingguan', $rows);
            $this->assertStringNotContainsString('Siklus', $rows);
        });
    }

    /** Jadwal pada tanggal yang sudah lewat diberi status sudah diangkut. */
    public function test_jadwal_tanggal_lampau_ditandai_sudah_diangkut(): void
    {
        $yesterday = $this->tanggal(-1);
        $location = $this->lokasi('Kantin TULT A1');
        $this->jadwal($this->kategori('Organik'), $location, [
            'berlaku_mulai' => $yesterday,
        ]);

        $this->browse(function (Browser $browser) use ($yesterday, $location) {
            $browser->visit('/jadwal-pengangkutan?tanggal='.$yesterday.'&lokasi='.$location->id_lokasi)
                ->assertSee('Sudah diangkut');
        });
    }

    /** Halaman publik menampilkan strip tanggal satu minggu dan tautan pengaturan pengingat. */
    public function test_halaman_publik_menampilkan_strip_mingguan_dan_tautan_pengingat(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/jadwal-pengangkutan')
                ->assertSee('Minggu Ini')
                ->assertSee('Min')
                ->assertSee('Sen')
                ->assertSee('Sel')
                ->assertSee('Rab')
                ->assertSee('Kam')
                ->assertSee('Jum')
                ->assertSee('Sab')
                ->assertSee('Atur Pengingat');
        });
    }

    private function tanggal(int $offset = 0): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->addDays($offset)->toDateString();
    }

    private function hari(string $tanggal): string
    {
        return ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'][
            CarbonImmutable::parse($tanggal, 'Asia/Jakarta')->dayOfWeek
        ];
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
