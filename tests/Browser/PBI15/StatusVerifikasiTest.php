<?php

namespace Tests\Browser\PBI15;

use App\Models\AktivitasPemilahan;
use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-38 · PBI-15 Melihat Status Verifikasi Aktivitas — test browser (Chrome) per test case di dokumen.
 * Satu method = satu TC (TC-15-01 s.d. TC-15-09). Jalan lambat lewat mode lambat di DuskTestCase.
 *
 * Model AI tiruan di server selalu menjawab label "plastic" skor 0,92:
 * - tong menerima Plastik                  → Valid → Terverifikasi otomatis
 * - kategori Plastik tidak ada di database → label tak dikenal → Ragu → Menunggu Validasi
 */
class StatusVerifikasiTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** Tong aktif yang hanya menerima Kertas (dipakai untuk menghasilkan hasil Ragu). */
    private function tongKertas(): LokasiTempatSampah
    {
        $kertas = KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Kertas'],
            ['kode' => 'KRT', 'warna_label' => '#eab308', 'status' => 'aktif'],
        );
        $tong = LokasiTempatSampah::factory()->create([
            'nama_lokasi' => 'Gedung Dusk',
            'kode_perangkat' => 'DUSK-KRT',
            'latitude' => -6.9752,
            'longitude' => 107.6297,
        ]);
        $tong->kategori()->sync([$kertas->id_kategori]);

        return $tong;
    }

    /** Pengguna memindai QR tong, lalu kamera tong mengirim foto. Mengembalikan aktivitas yang baru tercatat. */
    private function pindaiDanKirimFoto(Browser $browser, LokasiTempatSampah $tong): AktivitasPemilahan
    {
        $browser->visit('/pindai/'.$tong->kode_perangkat)
            ->waitForText("QR tong berhasil dipindai di {$tong->nama_lokasi}.");
        $this->assertSame(201, $this->kirimFotoDariTong($tong->kode_perangkat)->status());

        // Halaman Pindai pindah sendiri ke detail aktivitas begitu foto dari tong tercatat.
        $aktivitas = AktivitasPemilahan::where('id_lokasi', $tong->id_lokasi)->latest('id_aktivitas')->firstOrFail();
        $browser->waitForLocation('/aktivitas/'.$aktivitas->id_aktivitas, 15);

        return $aktivitas;
    }

    /** GET dari halaman yang sedang terbuka (sesi login ikut terbawa). Mengembalikan [kode HTTP, isi]. */
    private function ambilDariHalaman(Browser $browser, string $url): array
    {
        $js = <<<'JS'
            var x = new XMLHttpRequest();
            x.open('GET', arguments[0], false);
            x.setRequestHeader('Accept', 'application/json');
            x.send();
            return [x.status, x.responseText];
        JS;

        return $browser->driver->executeScript($js, [$url]);
    }

    /** Ukuran laravel.log sekarang; email (MAIL_MAILER=log) ditulis ke file ini. */
    private function posisiLog(): int
    {
        $file = storage_path('logs/laravel.log');
        clearstatcache(true, $file);

        return is_file($file) ? filesize($file) : 0;
    }

    /** Isi laravel.log sejak posisi tertentu. */
    private function logSejak(int $posisi): string
    {
        $file = storage_path('logs/laravel.log');
        clearstatcache(true, $file);

        return is_file($file) ? (string) file_get_contents($file, false, null, $posisi) : '';
    }

    // ---------------------------------------------------------------- Normal

    /** TC-15-01 · Tiga aktivitas beda status → badge kuning, hijau, merah di daftar. */
    public function test_tc_15_01_badge_tiga_warna_di_daftar(): void
    {
        $pengguna = $this->pengguna();
        $this->aktivitas($pengguna);
        $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);
        $this->aktivitas($pengguna, AktivitasPemilahan::DITOLAK);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)->visit('/aktivitas');

            $warna = $browser->script(<<<'JS'
                var hasil = {};
                document.querySelectorAll('table tbody tr td:nth-child(5) span').forEach(function (s) {
                    var teks = s.textContent.trim();
                    if (teks) hasil[teks] = getComputedStyle(s).backgroundColor;
                });
                return hasil;
            JS)[0];

            $this->assertSame('rgb(254, 243, 199)', $warna['Menunggu Validasi']); // kuning #FEF3C7
            $this->assertSame('rgb(232, 247, 238)', $warna['Terverifikasi']);     // hijau  #E8F7EE
            $this->assertSame('rgb(254, 226, 226)', $warna['Ditolak']);           // merah  #FEE2E2
        });
    }

    /** TC-15-02 · Tahap 1 Valid (label plastic) → sumber "Otomatis" dan +10 poin. */
    public function test_tc_15_02_terverifikasi_otomatis(): void
    {
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($tong) {
            $aktivitas = $this->pindaiDanKirimFoto($browser->loginAs($this->pengguna()), $tong);

            $browser->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Terverifikasi')
                ->assertSee('Sumber verifikasi')
                ->assertSee('Otomatis')
                ->assertSee('plastic')
                ->assertSee('Aktivitas terverifikasi · +10 poin')
                ->assertDontSee('Diverifikasi Admin');
        });
    }

    /** TC-15-03 · Tahap 2 disetujui "Admin Uji" → "Diverifikasi Admin · Admin Uji". */
    public function test_tc_15_03_terverifikasi_oleh_admin(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);
        $admin = $this->admin(['nama_lengkap' => 'Admin Uji']);

        $this->browse(function (Browser $penggunaBrowser, Browser $adminBrowser) use ($pengguna, $aktivitas, $admin) {
            $adminBrowser->loginAs($admin)
                ->visit('/admin/verifikasi/'.$aktivitas->id_aktivitas)
                ->press('Setujui')
                ->waitForText('Aktivitas disetujui.');

            $penggunaBrowser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Terverifikasi')
                ->assertSee('Diverifikasi Admin · Admin Uji')
                ->assertSee('+10 poin');
        });
    }

    /** TC-15-04 · Aktivitas Ragu → "Sedang ditinjau Admin"; JSON status {status: Menunggu Validasi, poin: null}. */
    public function test_tc_15_04_menunggu_validasi_tampilan_dan_json(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Menunggu Validasi')
                ->assertSee('Sedang ditinjau Admin')
                ->assertDontSee('Sumber verifikasi');

            [$kode, $isi] = $this->ambilDariHalaman($browser, '/aktivitas/'.$aktivitas->id_aktivitas.'/status');
            $this->assertSame(200, (int) $kode);
            $this->assertSame(['status' => 'Menunggu Validasi', 'poin' => null], json_decode($isi, true));
        });
    }

    /** TC-15-04 · Halaman Menunggu Validasi memperbarui diri sendiri setelah Admin menyetujui. */
    public function test_tc_15_04_menunggu_berubah_otomatis_setelah_admin_menyetujui(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);
        $admin = $this->admin();

        $this->browse(function (Browser $penggunaBrowser, Browser $adminBrowser) use ($pengguna, $aktivitas, $admin) {
            // Jendela 1: pengguna membuka detail yang masih menunggu.
            $penggunaBrowser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Menunggu Validasi')
                ->assertSee('Status diperiksa otomatis setiap 10 detik.');

            // Jendela 2: admin menyetujui.
            $adminBrowser->loginAs($admin)
                ->visit('/admin/verifikasi/'.$aktivitas->id_aktivitas)
                ->press('Setujui')
                ->waitForText('Aktivitas disetujui.');

            // Halaman pengguna memuat ulang sendiri tanpa disentuh (pemeriksaan tiap 10 detik).
            $penggunaBrowser->waitForText('Hasil: Terverifikasi', 25)
                ->assertDontSee('Status diperiksa otomatis setiap 10 detik.');
        });
    }

    /** TC-15-05 · Email terkirim 1× untuk Valid dan untuk penolakan Admin; tidak terkirim untuk Ragu. */
    public function test_tc_15_05_notifikasi_email_terkirim(): void
    {
        $pengguna = $this->pengguna(['email_kampus' => 'pemilik.dusk@student.telkomuniversity.ac.id']);
        $admin = $this->admin();
        $tongRagu = $this->tongKertas(); // dibuat sebelum kategori Plastik ada → hasil Ragu

        $this->browse(function (Browser $penggunaBrowser, Browser $adminBrowser) use ($pengguna, $admin, $tongRagu) {
            $penggunaBrowser->loginAs($pengguna);

            // 1) Ragu → masih Menunggu Validasi → tidak ada email.
            $posisi = $this->posisiLog();
            $ragu = $this->pindaiDanKirimFoto($penggunaBrowser, $tongRagu);
            $this->assertSame(AktivitasPemilahan::MENUNGGU, $ragu->status_verifikasi);
            $this->assertStringNotContainsString('Hasil verifikasi aktivitas', $this->logSejak($posisi));

            // 2) Valid otomatis → satu email Terverifikasi ke email kampus pemilik.
            $posisi = $this->posisiLog();
            $valid = $this->pindaiDanKirimFoto($penggunaBrowser, $this->tongPlastik());
            $log = $this->logSejak($posisi);
            $this->assertSame(1, substr_count($log, 'Hasil verifikasi aktivitas '.$this->kodeAktivitas($valid).': Terverifikasi'));
            $this->assertStringContainsString('pemilik.dusk@student.telkomuniversity.ac.id', $log);

            // 3) Admin menolak aktivitas Ragu → satu email Ditolak.
            $posisi = $this->posisiLog();
            $adminBrowser->loginAs($admin)
                ->visit('/admin/verifikasi/'.$ragu->id_aktivitas)
                ->type('alasan', 'Foto tidak jelas')
                ->press('Tolak')
                ->waitForText('Aktivitas ditolak.');
            $this->assertSame(1, substr_count($this->logSejak($posisi), 'Hasil verifikasi aktivitas '.$this->kodeAktivitas($ragu).': Ditolak'));

            // Pemilik melihat hasilnya di riwayat.
            $penggunaBrowser->visit('/aktivitas')
                ->assertSee($this->kodeAktivitas($valid))
                ->assertSee($this->kodeAktivitas($ragu));
        });
    }

    // ---------------------------------------------------------------- Exception

    /** TC-15-06 · Ditolak dengan alasan "Kategori tidak sesuai tempat sampah" → alasan tampil, poin 0. */
    public function test_tc_15_06_ditolak_dengan_alasan_poin_nol(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna, AktivitasPemilahan::DITOLAK);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Ditolak')
                ->assertSee('Alasan penolakan')
                ->assertSee('Kategori tidak sesuai tempat sampah')
                ->assertSee('Tanpa poin')
                ->assertDontSee('Ubah Catatan');

            [, $isi] = $this->ambilDariHalaman($browser, '/aktivitas/'.$aktivitas->id_aktivitas.'/status');
            $this->assertSame(['status' => 'Ditolak', 'poin' => 0], json_decode($isi, true));
        });
    }

    /** TC-15-07 · A membuka detail atau status milik B → 403. */
    public function test_tc_15_07_status_milik_pengguna_lain(): void
    {
        $milikB = $this->aktivitas($this->pengguna(['nama_lengkap' => 'Pengguna B']));

        $this->browse(function (Browser $browser) use ($milikB) {
            $browser->loginAs($this->pengguna(['nama_lengkap' => 'Pengguna A']))
                ->visit('/aktivitas/'.$milikB->id_aktivitas)
                ->assertSee('403')
                ->assertDontSee('Detail Aktivitas '.$this->kodeAktivitas($milikB));

            [$kode] = $this->ambilDariHalaman($browser, '/aktivitas/'.$milikB->id_aktivitas.'/status');
            $this->assertSame(403, (int) $kode);
        });
    }

    /** TC-15-08 · /aktivitas/99999 dan /aktivitas/99999/status → 404. */
    public function test_tc_15_08_id_tidak_ada(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/aktivitas/99999')
                ->assertSee('404');

            [$kode] = $this->ambilDariHalaman($browser, '/aktivitas/99999/status');
            $this->assertSame(404, (int) $kode);
        });
    }

    /** TC-15-09 · Tanpa login → halaman diarahkan ke login; JSON status 401. */
    public function test_tc_15_09_akses_tanpa_login(): void
    {
        $aktivitas = $this->aktivitas($this->pengguna());

        $this->browse(function (Browser $browser) use ($aktivitas) {
            $browser->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertPathIs('/login');

            [$kode] = $this->ambilDariHalaman($browser, '/aktivitas/'.$aktivitas->id_aktivitas.'/status');
            $this->assertSame(401, (int) $kode);
        });
    }
}
