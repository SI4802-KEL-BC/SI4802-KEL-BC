<?php

namespace Tests\Browser\PBI12;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-35 · PBI-12 Melihat Detail Lokasi Tempat Sampah — test browser (Chrome).
 * Method test_tc_12_xx mengikuti tabel test case PBI-12 di docs/Jira_PBI_1-18_PilahKu.md.
 */
class DetailLokasiTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    private const MARKER = '#peta-lokasi path.leaflet-interactive';

    /** TC-12-01 · Klik "Lihat Detail" pada marker A2 → halaman detail A2 tampil. */
    public function test_tc_12_01_membuka_detail_dari_marker_peta(): void
    {
        $a2 = $this->titikA2();

        $this->browse(function (Browser $browser) use ($a2) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta')
                ->waitUntil("document.querySelectorAll('".self::MARKER."').length === 1", 10)
                ->click(self::MARKER)
                ->waitFor('.leaflet-popup-content')
                ->with('.leaflet-popup-content', function (Browser $popup) {
                    $popup->clickLink('Lihat detail');
                })
                ->waitForLocation('/peta/'.$a2->id_lokasi);

            $this->assertDetailA2($browser);
        });
    }

    /** TC-12-02 · Klik A2 di daftar lokasi → halaman detail A2 tampil. */
    public function test_tc_12_02_membuka_detail_dari_daftar_lokasi(): void
    {
        $a2 = $this->titikA2();

        $this->browse(function (Browser $browser) use ($a2) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta')
                ->waitForTextIn('#daftar-lokasi', 'Gedung A2')
                ->with('#daftar-lokasi', function (Browser $daftar) {
                    $daftar->clickLink('Lihat detail');
                })
                ->waitForLocation('/peta/'.$a2->id_lokasi);

            $this->assertDetailA2($browser);
        });
    }

    /** TC-12-03 · A2 menerima Plastik (botol, gelas) dan Kertas (kardus) → jenis tampil di bawah kategori masing-masing. */
    public function test_tc_12_03_jenis_sampah_dikelompokkan_per_kategori(): void
    {
        $a2 = $this->titikA2();

        $this->browse(function (Browser $browser) use ($a2) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta/'.$a2->id_lokasi)
                ->assertSee('Kategori & Jenis Sampah yang Diterima');

            // Setiap kartu kategori (article) memuat jenis sampahnya sendiri.
            $kartuPlastik = $this->kartuKategori($browser, 'Plastik');
            $kartuKertas = $this->kartuKategori($browser, 'Kertas');

            $this->assertStringContainsString('Botol plastik', $kartuPlastik);
            $this->assertStringContainsString('Gelas plastik', $kartuPlastik);
            $this->assertStringNotContainsString('Kardus', $kartuPlastik);

            $this->assertStringContainsString('Kardus', $kartuKertas);
            $this->assertStringNotContainsString('Botol plastik', $kartuKertas);
        });
    }

    /** TC-12-04 · Buka detail titik B1 yang Nonaktif → halaman "Lokasi tidak ditemukan". */
    public function test_tc_12_04_membuka_lokasi_nonaktif(): void
    {
        $b1 = LokasiTempatSampah::factory()->create([
            'kode_titik' => 'B1',
            'nama_lokasi' => 'Lab B1',
            'status' => 'nonaktif',
            'latitude' => -6.9760,
            'longitude' => 107.6310,
        ]);

        $this->browse(function (Browser $browser) use ($b1) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta/'.$b1->id_lokasi)
                ->assertTitle('Lokasi Tidak Tersedia · PilahKu')
                ->assertSee('Lokasi tidak lagi tersedia.')
                ->assertSee('tidak ditemukan di sistem')
                ->assertDontSee('Lab B1')
                ->clickLink('Kembali ke Peta')
                ->assertPathIs('/peta');
        });
    }

    /** TC-12-05 · Buka ID lokasi yang tidak ada (/peta/99999) → 404. */
    public function test_tc_12_05_membuka_id_lokasi_yang_tidak_ada(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta/99999')
                // Halaman ini dikirim dengan status 404 oleh PetaController::show
                // (status code-nya diuji di tests/Feature/PBI12, Dusk tidak bisa membacanya).
                ->assertTitle('Lokasi Tidak Tersedia · PilahKu')
                ->assertSee('Lokasi tidak lagi tersedia.')
                ->assertSee('tidak ditemukan di sistem');
        });
    }

    /** Titik A2 aktif yang menerima Plastik (botol, gelas) dan Kertas (kardus). */
    private function titikA2(): LokasiTempatSampah
    {
        $plastik = $this->kategoriPlastik();
        $kertas = KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Kertas'],
            ['kode' => 'KRT', 'warna_label' => '#f59e0b', 'status' => 'aktif'],
        );

        JenisSampah::create(['id_kategori' => $plastik->id_kategori, 'nama_jenis' => 'Botol plastik', 'diterima' => true]);
        JenisSampah::create(['id_kategori' => $plastik->id_kategori, 'nama_jenis' => 'Gelas plastik', 'diterima' => true]);
        JenisSampah::create(['id_kategori' => $kertas->id_kategori, 'nama_jenis' => 'Kardus', 'diterima' => true]);

        $a2 = LokasiTempatSampah::factory()->create([
            'kode_titik' => 'A2',
            'nama_lokasi' => 'Gedung A2',
            'area' => 'Gedung A',
            'fasilitas' => 'Tong 3 warna, Wastafel',
            'status' => 'aktif',
            'latitude' => -6.974500,
            'longitude' => 107.630400,
        ]);
        $a2->kategori()->sync([$plastik->id_kategori, $kertas->id_kategori]);

        return $a2;
    }

    /** Nama, kode titik, area, koordinat, dan fasilitas A2 tampil di halaman detail. */
    private function assertDetailA2(Browser $browser): void
    {
        $browser->assertSee('Gedung A2')
            ->assertSee('A2')
            ->assertSee('Gedung A')
            ->assertSee('-6.9745')
            ->assertSee('107.6304')
            ->assertSee('Tong 3 warna')
            ->assertSee('Wastafel')
            ->assertSee('Plastik')
            ->assertSee('Kertas');
    }

    /** Teks satu kartu kategori pada bagian "Kategori & Jenis Sampah yang Diterima". */
    private function kartuKategori(Browser $browser, string $namaKategori): string
    {
        $teks = $browser->script(
            "const h = [...document.querySelectorAll('article h3')].find(el => el.textContent.trim() === ".json_encode($namaKategori).");"
            .' return h ? h.closest("article").innerText : "";'
        )[0];

        $this->assertNotSame('', $teks, "Kartu kategori {$namaKategori} tidak ditemukan.");

        return $teks;
    }
}
