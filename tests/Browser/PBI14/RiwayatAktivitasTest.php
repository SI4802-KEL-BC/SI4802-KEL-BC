<?php

namespace Tests\Browser\PBI14;

use App\Models\AktivitasPemilahan;
use App\Models\KategoriSampah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\BrowserLambat;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-37 · PBI-14 Melihat Riwayat Aktivitas Pemilahan — test browser (Chrome) per test case di dokumen.
 * Satu method = satu TC (TC-14-01 s.d. TC-14-10). Jalan lambat lewat mode lambat di DuskTestCase.
 */
class RiwayatAktivitasTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** Jumlah baris di tabel riwayat (tampilan desktop). */
    private function jumlahBaris(Browser $browser): int
    {
        return (int) $browser->script("return document.querySelectorAll('table tbody tr').length;")[0];
    }

    /** Kode aktivitas di baris tabel, berurutan dari atas. */
    private function urutanKode(Browser $browser): array
    {
        return $browser->script(
            "return Array.from(document.querySelectorAll('table tbody tr td:first-child a')).map(a => a.textContent.trim());"
        )[0];
    }

    /** Mengisi input tanggal lewat skrip (format input date di Chrome bergantung bahasa komputer). */
    private function isiTanggal(Browser $browser, string $nama, string $tanggal): Browser
    {
        $browser->script("document.querySelector('input[name=\"{$nama}\"]').value = '{$tanggal}';");

        return $browser->pause(BrowserLambat::$jeda);
    }

    /** Menggulir ke tombol nomor halaman lalu mengkliknya. */
    private function keHalaman(int $halaman, Browser $browser): Browser
    {
        $selector = 'a[aria-label="Go to page '.$halaman.'"]';
        $browser->script("document.querySelector('{$selector}').scrollIntoView({block: 'center'});");

        return $browser->pause(BrowserLambat::$jeda)->click($selector);
    }

    private function kategoriKertas(): KategoriSampah
    {
        return KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Kertas'],
            ['kode' => 'KRT', 'warna_label' => '#eab308', 'status' => 'aktif'],
        );
    }

    // ---------------------------------------------------------------- Normal

    /** TC-14-01 · A punya 5 aktivitas, B punya 3 → A hanya melihat 5 miliknya, urut terbaru. */
    public function test_tc_14_01_riwayat_milik_sendiri_urut_terbaru(): void
    {
        $a = $this->pengguna(['nama_lengkap' => 'Pengguna A']);
        $b = $this->pengguna(['nama_lengkap' => 'Pengguna B']);

        $milikA = collect(range(1, 5))->map(fn ($i) => $this->aktivitas($a, AktivitasPemilahan::MENUNGGU, [
            'tanggal_waktu' => now()->subDays(6 - $i), // aktivitas ke-5 paling baru
        ]));
        $milikB = collect(range(1, 3))->map(fn () => $this->aktivitas($b));

        $this->browse(function (Browser $browser) use ($a, $milikA, $milikB) {
            $browser->loginAs($a)
                ->visit('/pindai')
                ->clickLink('Aktivitas Saya')
                ->waitForLocation('/aktivitas')
                ->assertSee('Aktivitas Saya');

            $this->assertSame(5, $this->jumlahBaris($browser));
            $this->assertSame(
                $milikA->reverse()->map(fn ($x) => $this->kodeAktivitas($x))->values()->all(),
                $this->urutanKode($browser),
            );
            foreach ($milikB as $x) {
                $browser->assertDontSee($this->kodeAktivitas($x));
            }
        });
    }

    /** TC-14-02 · 15 aktivitas → halaman 1 berisi 10, halaman 2 berisi 5. */
    public function test_tc_14_02_pagination_10_per_halaman(): void
    {
        $pengguna = $this->pengguna();
        foreach (range(1, 15) as $i) {
            $this->aktivitas($pengguna, AktivitasPemilahan::MENUNGGU, ['tanggal_waktu' => now()->subMinutes($i)]);
        }

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/aktivitas');
            $this->assertSame(10, $this->jumlahBaris($browser));

            $this->keHalaman(2, $browser)
                ->waitForLocation('/aktivitas')
                ->assertQueryStringHas('page', '2');
            $this->assertSame(5, $this->jumlahBaris($browser));
        });
    }

    /** TC-14-03 · Filter status Ditolak → hanya aktivitas Ditolak yang tampil. */
    public function test_tc_14_03_filter_status(): void
    {
        $pengguna = $this->pengguna();
        $menunggu = $this->aktivitas($pengguna);
        $terverifikasi = $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);
        $ditolak = $this->aktivitas($pengguna, AktivitasPemilahan::DITOLAK);

        $this->browse(function (Browser $browser) use ($pengguna, $menunggu, $terverifikasi, $ditolak) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas')
                ->select('status', AktivitasPemilahan::DITOLAK)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan'))
                ->assertQueryStringHas('status', AktivitasPemilahan::DITOLAK)
                ->assertSee($this->kodeAktivitas($ditolak))
                ->assertDontSee($this->kodeAktivitas($menunggu))
                ->assertDontSee($this->kodeAktivitas($terverifikasi));
            $this->assertSame(1, $this->jumlahBaris($browser));
        });
    }

    /** TC-14-04 · Filter tanggal + kategori; link halaman 2 tetap membawa parameter filter. */
    public function test_tc_14_04_filter_tanggal_dan_kategori_terbawa_di_pagination(): void
    {
        $pengguna = $this->pengguna();
        $plastik = $this->kategoriPlastik();
        $kertas = $this->kategoriKertas();
        $awal = Carbon::parse('2026-11-01 08:00:00');

        // 12 Plastik di dalam rentang → 10 di halaman 1, 2 di halaman 2.
        foreach (range(0, 11) as $i) {
            $this->aktivitas($pengguna, AktivitasPemilahan::MENUNGGU, ['tanggal_waktu' => $awal->copy()->addHours($i * 10)]);
        }
        // Tidak boleh ikut: kategori lain di dalam rentang, dan Plastik di luar rentang.
        $kertasDalamRentang = $this->aktivitas($pengguna, AktivitasPemilahan::MENUNGGU, [
            'id_kategori' => $kertas->id_kategori, 'tanggal_waktu' => '2026-11-03 09:00:00',
        ]);
        $plastikLuarRentang = $this->aktivitas($pengguna, AktivitasPemilahan::MENUNGGU, ['tanggal_waktu' => '2026-10-20 09:00:00']);

        $this->browse(function (Browser $browser) use ($pengguna, $plastik, $kertasDalamRentang, $plastikLuarRentang) {
            $browser->loginAs($pengguna)->visit('/aktivitas');
            $this->isiTanggal($browser, 'dari', '2026-11-01');
            $this->isiTanggal($browser, 'sampai', '2026-11-07');
            $browser->select('kategori', (string) $plastik->id_kategori)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan'))
                ->assertQueryStringHas('dari', '2026-11-01')
                ->assertQueryStringHas('sampai', '2026-11-07')
                ->assertQueryStringHas('kategori', (string) $plastik->id_kategori)
                ->assertDontSee($this->kodeAktivitas($kertasDalamRentang))
                ->assertDontSee($this->kodeAktivitas($plastikLuarRentang));
            $this->assertSame(10, $this->jumlahBaris($browser));

            $this->keHalaman(2, $browser)
                ->waitForLocation('/aktivitas')
                ->assertQueryStringHas('page', '2')
                ->assertQueryStringHas('dari', '2026-11-01')
                ->assertQueryStringHas('sampai', '2026-11-07')
                ->assertQueryStringHas('kategori', (string) $plastik->id_kategori);
            $this->assertSame(2, $this->jumlahBaris($browser));
        });
    }

    /** TC-14-05 · Klik salah satu item riwayat → masuk ke halaman detail aktivitas. */
    public function test_tc_14_05_membuka_detail_dari_riwayat(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);
        $kode = $this->kodeAktivitas($aktivitas);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas, $kode) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas')
                ->clickLink($kode)
                ->waitForLocation('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Detail Aktivitas '.$kode)
                ->clickLink('Kembali ke riwayat')
                ->waitForLocation('/aktivitas')
                ->assertSee($kode);
        });
    }

    // ---------------------------------------------------------------- Exception

    /** TC-14-06 · Pengguna baru tanpa aktivitas → pesan riwayat kosong. */
    public function test_tc_14_06_riwayat_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/aktivitas')
                ->assertSee('Belum ada aktivitas yang tercatat');
        });
    }

    /** TC-14-07 · Filter yang tidak cocok dengan data apa pun → pesan filter tanpa hasil. */
    public function test_tc_14_07_filter_tanpa_hasil(): void
    {
        $pengguna = $this->pengguna();
        $this->aktivitas($pengguna);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas')
                ->select('status', AktivitasPemilahan::DITOLAK)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan'))
                ->assertSee('Tidak ada aktivitas sesuai filter')
                ->clickLink('Reset filter')
                ->waitForLocation('/aktivitas')
                ->assertDontSee('Tidak ada aktivitas sesuai filter');
        });
    }

    /** TC-14-08 · Tanggal terbalik dan status tidak dikenal → pesan validasi. */
    public function test_tc_14_08_tanggal_terbalik_atau_status_tidak_dikenal(): void
    {
        $pengguna = $this->pengguna();
        $this->aktivitas($pengguna);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/aktivitas');
            $this->isiTanggal($browser, 'dari', '2026-10-31');
            $this->isiTanggal($browser, 'sampai', '2026-10-01');
            $browser->waitForReload(fn (Browser $b) => $b->press('Terapkan'))
                ->assertSee('Tanggal awal harus sebelum tanggal akhir');

            $browser->visit('/aktivitas?status=Asal')
                ->assertSee('Status tidak dikenal.');
        });
    }

    /** TC-14-09 · Membuka riwayat tanpa login → diarahkan ke halaman login. */
    public function test_tc_14_09_akses_tanpa_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/aktivitas')
                ->assertPathIs('/login');
        });
    }

    /** TC-14-10 · A membuka detail aktivitas milik B → 403. */
    public function test_tc_14_10_detail_milik_pengguna_lain(): void
    {
        $milikB = $this->aktivitas($this->pengguna(['nama_lengkap' => 'Pengguna B']));

        $this->browse(function (Browser $browser) use ($milikB) {
            $browser->loginAs($this->pengguna(['nama_lengkap' => 'Pengguna A']))
                ->visit('/aktivitas/'.$milikB->id_aktivitas)
                ->assertSee('403')
                ->assertDontSee('Detail Aktivitas '.$this->kodeAktivitas($milikB));
        });
    }
}
