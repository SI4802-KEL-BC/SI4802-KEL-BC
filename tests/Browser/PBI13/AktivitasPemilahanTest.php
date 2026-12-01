<?php

namespace Tests\Browser\PBI13;

use App\Models\AktivitasPemilahan;
use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use App\Models\SesiPembuangan;
use App\Models\TransaksiPoin;
use App\Models\VerifikasiSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-36 · PBI-13 Mengelola Aktivitas Pemilahan — test browser (Chrome) per test case di dokumen.
 * Satu method = satu TC (TC-13-01 s.d. TC-13-17). Jalan lambat lewat mode lambat di DuskTestCase.
 *
 * Model AI tiruan di server selalu menjawab label "plastic" skor 0,92, jadi hasilnya diatur lewat data:
 * - tong menerima Plastik                      → Valid → Terverifikasi + poin
 * - kategori Plastik tidak ada di database     → label tak dikenal → Ragu → Menunggu Validasi
 * - Plastik ada tetapi tong hanya menerima Kertas → Tidak Valid → Ditolak
 */
class AktivitasPemilahanTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** Tong aktif yang hanya menerima Kertas. */
    private function tongKertas(string $kodePerangkat = 'DUSK-KRT'): LokasiTempatSampah
    {
        $kertas = KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Kertas'],
            ['kode' => 'KRT', 'warna_label' => '#eab308', 'status' => 'aktif'],
        );
        $tong = LokasiTempatSampah::factory()->create([
            'nama_lokasi' => 'Gedung Dusk',
            'kode_perangkat' => $kodePerangkat,
            'latitude' => -6.9752,
            'longitude' => 107.6297,
        ]);
        $tong->kategori()->sync([$kertas->id_kategori]);

        return $tong;
    }

    /** Pengguna memindai QR tong lewat URL di QR, sampai pesan berhasil tampil. */
    private function pindaiQr(Browser $browser, LokasiTempatSampah $tong): Browser
    {
        return $browser->visit('/pindai/'.$tong->kode_perangkat)
            ->waitForText("QR tong berhasil dipindai di {$tong->nama_lokasi}.");
    }

    /** Kirim permintaan ubah/batal langsung dari halaman (tanpa tombol), mengembalikan kode status HTTP. */
    private function kirimDariHalaman(Browser $browser, string $method): int
    {
        $js = <<<'JS'
            var token = document.querySelector('meta[name="csrf-token"]').content;
            var metode = arguments[0];
            var url = location.pathname + (metode === 'PATCH' ? '/catatan' : '');
            var x = new XMLHttpRequest();
            x.open('POST', url, false);
            x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            x.setRequestHeader('X-CSRF-TOKEN', token);
            x.setRequestHeader('Accept', 'application/json');
            x.send('_method=' + metode + '&catatan=coba');
            return x.status;
        JS;

        return (int) $browser->driver->executeScript($js, [$method]);
    }

    // ---------------------------------------------------------------- Normal

    /** TC-13-01 · Halaman Pindai QR dan halaman QR tong (Admin). */
    public function test_tc_13_01_halaman_pindai_qr_dan_qr_tong_admin(): void
    {
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($tong) {
            $browser->loginAs($this->pengguna())
                ->visit('/pindai')
                ->assertSee('Pindai QR Tong Sampah')
                ->assertSee('Nyalakan kamera & pindai')
                ->assertPresent('#kode_perangkat')
                ->assertSee('Mulai Sesi');

            $browser->loginAs($this->admin())
                ->visit('/admin/qr-tong')
                ->assertSee('QR Tong Sampah')
                ->assertSee($tong->kode_perangkat)
                ->assertSee('/pindai/'.$tong->kode_perangkat)
                ->assertPresent('[aria-label="QR tong '.$tong->kode_perangkat.'"] svg');
        });
    }

    /** TC-13-02 · Pindai QR tong valid → sesi Aktif atas nama pengguna, hitung mundur tampil. */
    public function test_tc_13_02_pindai_qr_tong_valid_membuat_sesi_aktif(): void
    {
        $pengguna = $this->pengguna();
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($pengguna, $tong) {
            $this->pindaiQr($browser->loginAs($pengguna), $tong)
                ->assertSee("QR berhasil dipindai di {$tong->nama_lokasi}")
                ->assertPresent('#hitung-mundur');
        });

        $sesi = SesiPembuangan::sole();
        $this->assertSame(SesiPembuangan::AKTIF, $sesi->status_sesi);
        $this->assertSame($pengguna->id_pengguna, (int) $sesi->id_pengguna);
        $this->assertTrue($sesi->kedaluwarsa_pada->isFuture());
    }

    /** TC-13-03 · Foto masuk → aktivitas Menunggu Validasi, sesi Selesai, verifikasi tahap 1 tersimpan. */
    public function test_tc_13_03_foto_masuk_membuat_aktivitas_menunggu_validasi(): void
    {
        $tong = $this->tongKertas();   // kategori Plastik tidak ada → label tak dikenal → Ragu

        $this->browse(function (Browser $browser) use ($tong) {
            $this->pindaiQr($browser->loginAs($this->pengguna()), $tong);

            $this->assertSame(201, $this->kirimFotoDariTong($tong->kode_perangkat)->status());

            // Halaman Pindai menunggu foto, lalu pindah sendiri ke hasil verifikasi.
            $aktivitas = AktivitasPemilahan::sole();
            $browser->waitForLocation('/aktivitas/'.$aktivitas->id_aktivitas, 15)
                ->assertSee('Sedang ditinjau Admin')
                ->visit('/aktivitas')
                ->assertSee($this->kodeAktivitas($aktivitas))
                ->assertSee('Menunggu Validasi');
        });

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame(AktivitasPemilahan::MENUNGGU, $aktivitas->status_verifikasi);
        $this->assertSame(SesiPembuangan::SELESAI, SesiPembuangan::sole()->status_sesi);
        $this->assertSame(1, VerifikasiSampah::where('id_aktivitas', $aktivitas->id_aktivitas)->where('tahap', 1)->count());
    }

    /** TC-13-04 · Label plastic skor 0,92 di tong yang menerima Plastik → Terverifikasi + poin. */
    public function test_tc_13_04_skor_tinggi_dan_kategori_diterima_terverifikasi_dengan_poin(): void
    {
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($tong) {
            $this->pindaiQr($browser->loginAs($this->pengguna()), $tong);
            $this->kirimFotoDariTong($tong->kode_perangkat);

            $aktivitas = AktivitasPemilahan::sole();
            $browser->waitForLocation('/aktivitas/'.$aktivitas->id_aktivitas, 15)
                ->assertSee('Terverifikasi')
                ->assertSee('+10');
        });

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, $aktivitas->status_verifikasi);
        $this->assertSame(1, TransaksiPoin::where('id_aktivitas', $aktivitas->id_aktivitas)->count());
    }

    /** TC-13-05 · Skor rendah masuk antrean, lalu Admin menyetujui → tahap 2 tercatat dengan nama Admin. */
    public function test_tc_13_05_antrean_ragu_lalu_admin_menyetujui(): void
    {
        $aktivitas = $this->aktivitas($this->pengguna());
        $admin = $this->admin();
        $kode = $this->kodeAktivitas($aktivitas);

        $this->browse(function (Browser $browser) use ($admin, $kode) {
            $browser->loginAs($admin)
                ->visit('/admin/verifikasi')
                ->assertSee($kode)
                ->clickLink($kode)
                ->waitForText('Tinjau Aktivitas '.$kode)
                ->press('Setujui')
                ->waitForText('Aktivitas disetujui.');
        });

        $this->assertSame(AktivitasPemilahan::TERVERIFIKASI, $aktivitas->fresh()->status_verifikasi);
        $this->assertSame(
            $admin->id_pengguna,
            (int) VerifikasiSampah::where('id_aktivitas', $aktivitas->id_aktivitas)->where('tahap', 2)->value('id_verifikator'),
        );
    }

    /** TC-13-05 · Skor rendah masuk antrean, lalu Admin menolak dengan alasan → Ditolak, poin 0. */
    public function test_tc_13_05_antrean_ragu_lalu_admin_menolak_dengan_alasan(): void
    {
        $aktivitas = $this->aktivitas($this->pengguna());

        $this->browse(function (Browser $browser) use ($aktivitas) {
            $browser->loginAs($this->admin())
                ->visit('/admin/verifikasi/'.$aktivitas->id_aktivitas)
                ->type('alasan', 'Foto tidak jelas')
                ->press('Tolak')
                ->waitForText('Aktivitas ditolak.');
        });

        $aktivitas->refresh();
        $this->assertSame(AktivitasPemilahan::DITOLAK, $aktivitas->status_verifikasi);
        $this->assertSame('Foto tidak jelas', $aktivitas->alasan_penolakan);
        $this->assertSame(0, (int) $aktivitas->poin_diperoleh);
    }

    /** TC-13-06 · Membuka detail aktivitas sendiri → data dan hasil verifikasi tampil. */
    public function test_tc_13_06_detail_aktivitas_sendiri(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Detail Aktivitas '.$this->kodeAktivitas($aktivitas))
                ->assertSee('Plastik')
                ->assertSee('Kantin Dusk')
                ->assertSee('Terverifikasi')
                ->assertSee('plastic');
        });
    }

    /** TC-13-07 · Ubah catatan "Botol bekas kantin" → tersimpan, status tetap Menunggu Validasi. */
    public function test_tc_13_07_ubah_catatan_saat_menunggu_validasi(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->press('Ubah Catatan')
                ->waitFor('#modal-catatan[open]')
                ->type('catatan', 'Botol bekas kantin')
                ->press('Simpan Catatan')
                ->waitForText('Catatan berhasil disimpan.')
                ->assertSee('Botol bekas kantin');
        });

        $aktivitas->refresh();
        $this->assertSame('Botol bekas kantin', $aktivitas->catatan);
        $this->assertSame(AktivitasPemilahan::MENUNGGU, $aktivitas->status_verifikasi);
    }

    /** TC-13-08 · Klik Batalkan → Ya → aktivitas dan verifikasinya terhapus, hilang dari antrean Admin. */
    public function test_tc_13_08_batalkan_aktivitas(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);
        $kode = $this->kodeAktivitas($aktivitas);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas, $kode) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->press('Batalkan Aktivitas')
                ->waitFor('#modal-batal[open]')
                ->press('Ya, Batalkan')
                ->waitForLocation('/pindai')
                ->assertSee('Aktivitas berhasil dibatalkan.');

            $browser->loginAs($this->admin())
                ->visit('/admin/verifikasi')
                ->assertDontSee($kode);
        });

        $this->assertNull(AktivitasPemilahan::find($aktivitas->id_aktivitas));
        $this->assertSame(0, VerifikasiSampah::where('id_aktivitas', $aktivitas->id_aktivitas)->count());
    }

    // ---------------------------------------------------------------- Exception

    /** TC-13-09 · Kode tong acak ditolak dengan pesan, sesi tidak dibuat. */
    public function test_tc_13_09_kode_tong_tidak_dikenal_ditolak(): void
    {
        $this->tongPlastik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/pindai')
                ->type('kode_perangkat', 'KODE-ACAK')
                ->press('Mulai Sesi')
                ->waitForText('Kode tong "KODE-ACAK" tidak dikenali.');
        });

        $this->assertSame(0, SesiPembuangan::count());
    }

    /** TC-13-09 · Tong nonaktif ditolak dengan pesan, sesi tidak dibuat. */
    public function test_tc_13_09_tong_nonaktif_ditolak(): void
    {
        $tong = $this->tongPlastik(['status' => 'nonaktif']);

        $this->browse(function (Browser $browser) use ($tong) {
            $browser->loginAs($this->pengguna())
                ->visit('/pindai/'.$tong->kode_perangkat)
                ->waitForText('Tong sampah ini sedang tidak aktif.');
        });

        $this->assertSame(0, SesiPembuangan::count());
    }

    /** TC-13-09 · Tong yang sedang dipakai pengguna lain ditolak dengan pesan. */
    public function test_tc_13_09_tong_dipakai_pengguna_lain_ditolak(): void
    {
        $tong = $this->tongPlastik();
        SesiPembuangan::factory()->create([
            'id_pengguna' => $this->pengguna(['nama_lengkap' => 'Orang Lain'])->id_pengguna,
            'id_lokasi' => $tong->id_lokasi,
        ]);

        $this->browse(function (Browser $browser) use ($tong) {
            $browser->loginAs($this->pengguna())
                ->visit('/pindai/'.$tong->kode_perangkat)
                ->waitForText('Tong ini sedang dipakai pengguna lain.');
        });

        $this->assertSame(1, SesiPembuangan::count());
    }

    /** TC-13-10 · Tidak ada foto sampai batas waktu → sesi Kedaluwarsa, tidak ada aktivitas. */
    public function test_tc_13_10_sesi_kedaluwarsa_tanpa_foto(): void
    {
        $pengguna = $this->pengguna();
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($pengguna, $tong) {
            $this->pindaiQr($browser->loginAs($pengguna), $tong)->assertPresent('#hitung-mundur');

            // Waktu 5 menit dianggap sudah lewat, lalu penjadwal menandai sesi.
            SesiPembuangan::query()->update(['kedaluwarsa_pada' => now()->subMinute()]);
            Artisan::call('sesi:kedaluwarsa');

            $browser->visit('/pindai')->assertMissing('#hitung-mundur');
        });

        $this->assertSame(SesiPembuangan::KEDALUWARSA, SesiPembuangan::sole()->status_sesi);
        $this->assertSame(422, $this->kirimFotoDariTong($tong->kode_perangkat)->status());
        $this->assertSame(0, AktivitasPemilahan::count());
    }

    /** TC-13-11 · Kategori tidak diterima lokasi → Ditolak "Kategori tidak sesuai tempat sampah", poin 0. */
    public function test_tc_13_11_kategori_tidak_diterima_lokasi_ditolak(): void
    {
        $this->kategoriPlastik();          // label plastic dikenali sebagai Plastik
        $tong = $this->tongKertas();       // tetapi tong hanya menerima Kertas

        $this->browse(function (Browser $browser) use ($tong) {
            $this->pindaiQr($browser->loginAs($this->pengguna()), $tong);
            $this->kirimFotoDariTong($tong->kode_perangkat);

            $browser->waitForLocation('/aktivitas/'.AktivitasPemilahan::sole()->id_aktivitas, 15)
                ->assertSee('Ditolak')
                ->assertSee('Kategori tidak sesuai tempat sampah')
                ->assertSee('Tanpa poin');
        });

        $aktivitas = AktivitasPemilahan::sole();
        $this->assertSame(AktivitasPemilahan::DITOLAK, $aktivitas->status_verifikasi);
        $this->assertSame(0, (int) $aktivitas->poin_diperoleh);
    }

    /** TC-13-12 · Aktivitas Terverifikasi: tombol ubah/batal tidak tampil dan permintaan langsung ditolak 403. */
    public function test_tc_13_12_ubah_atau_batal_setelah_terverifikasi_ditolak(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna, AktivitasPemilahan::TERVERIFIKASI);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Terverifikasi')
                ->assertDontSee('Ubah Catatan')
                ->assertDontSee('Batalkan Aktivitas');

            $this->assertSame(403, $this->kirimDariHalaman($browser, 'PATCH'));
            $this->assertSame(403, $this->kirimDariHalaman($browser, 'DELETE'));
        });

        $this->assertNotNull($aktivitas->fresh());
        $this->assertNull($aktivitas->fresh()->catatan);
    }

    /** TC-13-13 · Admin menolak tanpa alasan → validasi gagal "Alasan wajib diisi". */
    public function test_tc_13_13_admin_menolak_tanpa_alasan(): void
    {
        $aktivitas = $this->aktivitas($this->pengguna());

        $this->browse(function (Browser $browser) use ($aktivitas) {
            $browser->loginAs($this->admin())
                ->visit('/admin/verifikasi/'.$aktivitas->id_aktivitas)
                ->press('Tolak')
                ->waitForText('Alasan wajib diisi');
        });

        $this->assertSame(AktivitasPemilahan::MENUNGGU, $aktivitas->fresh()->status_verifikasi);
    }

    /** TC-13-14 · Foto tanpa token / token salah → 401, data tidak tersimpan. */
    public function test_tc_13_14_foto_tanpa_token_atau_token_salah_ditolak(): void
    {
        $tong = $this->tongPlastik();

        $this->browse(function (Browser $browser) use ($tong) {
            $this->pindaiQr($browser->loginAs($this->pengguna()), $tong);

            $this->assertSame(401, $this->kirimFotoDariTong($tong->kode_perangkat, null)->status());
            $this->assertSame(401, $this->kirimFotoDariTong($tong->kode_perangkat, 'token-salah')->status());

            $browser->visit('/aktivitas')->assertSee('Belum ada aktivitas yang tercatat');
        });

        $this->assertSame(0, AktivitasPemilahan::count());
        $this->assertSame(SesiPembuangan::AKTIF, SesiPembuangan::sole()->status_sesi);
    }

    /** TC-13-15 · User A membuka aktivitas milik User B → 403. */
    public function test_tc_13_15_akses_aktivitas_milik_pengguna_lain(): void
    {
        $aktivitasB = $this->aktivitas($this->pengguna(['nama_lengkap' => 'Pengguna B']));

        $this->browse(function (Browser $browser) use ($aktivitasB) {
            $browser->loginAs($this->pengguna(['nama_lengkap' => 'Pengguna A']))
                ->visit('/aktivitas/'.$aktivitasB->id_aktivitas)
                ->assertSee('403')
                ->assertDontSee('Detail Aktivitas '.$this->kodeAktivitas($aktivitasB));
        });
    }

    /** TC-13-16 · Tanpa login → diarahkan ke login; User biasa ke halaman Admin → 403. */
    public function test_tc_13_16_tanpa_login_atau_bukan_admin(): void
    {
        $this->tongPlastik();

        $this->browse(function (Browser $browser) {
            $browser->visit('/pindai')->assertPathIs('/login');

            $browser->loginAs($this->pengguna())
                ->visit('/admin/verifikasi')
                ->assertSee('403')
                ->visit('/admin/qr-tong')
                ->assertSee('403');
        });
    }

    /** TC-13-17 · Klik Batalkan lalu pilih "Kembali" → aktivitas tidak berubah. */
    public function test_tc_13_17_batalkan_lalu_kembali(): void
    {
        $pengguna = $this->pengguna();
        $aktivitas = $this->aktivitas($pengguna);

        $this->browse(function (Browser $browser) use ($pengguna, $aktivitas) {
            $browser->loginAs($pengguna)
                ->visit('/aktivitas/'.$aktivitas->id_aktivitas)
                ->press('Batalkan Aktivitas')
                ->waitFor('#modal-batal[open]')
                ->within('#modal-batal', fn (Browser $modal) => $modal->press('Kembali'))
                ->waitUntilMissing('#modal-batal[open]')
                ->assertPathIs('/aktivitas/'.$aktivitas->id_aktivitas)
                ->assertSee('Menunggu Validasi');
        });

        $this->assertNotNull($aktivitas->fresh());
        $this->assertSame(AktivitasPemilahan::MENUNGGU, $aktivitas->fresh()->status_verifikasi);
    }
}
