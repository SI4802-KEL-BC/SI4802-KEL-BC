<?php

namespace Tests\Browser\PBI11;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-34 · PBI-11 Melihat Peta Lokasi Tempat Sampah — test browser (Chrome).
 * Method test_tc_11_xx mengikuti tabel test case PBI-11 di docs/Jira_PBI_1-18_PilahKu.md.
 */
class PetaLokasiTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** Penanda titik Leaflet (circleMarker) yang tergambar di peta. */
    private const MARKER = '#peta-lokasi path.leaflet-interactive';

    /** TC-11-01 · Ada 6 titik aktif → 6 marker tampil. */
    public function test_tc_11_01_menampilkan_seluruh_titik_aktif_di_peta(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta')
                ->assertSee('Peta Tempat Sampah');

            $this->tungguJumlahMarker($browser, 6);

            $browser->assertSeeIn('#jumlah-lokasi', '6')
                ->assertSeeIn('#daftar-lokasi', 'Kantin TULT')
                ->assertSeeIn('#daftar-lokasi', 'Gedung A2');
        });
    }

    /** TC-11-02 · Filter kategori Plastik → hanya titik yang menerima Plastik. */
    public function test_tc_11_02_filter_titik_berdasarkan_kategori(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta');
            $this->tungguJumlahMarker($browser, 6);

            $browser->click('#filter-kategori button[data-category="'.$this->kategoriPlastik()->id_kategori.'"]');
            $this->tungguJumlahMarker($browser, 3);

            $browser->assertSeeIn('#daftar-lokasi', 'Gedung A2')
                ->assertSeeIn('#daftar-lokasi', 'Kantin TULT')
                ->assertSeeIn('#daftar-lokasi', 'Perpustakaan A3')
                ->assertDontSeeIn('#daftar-lokasi', 'Taman A4')
                ->assertDontSeeIn('#daftar-lokasi', 'Masjid A5');
        });
    }

    /** TC-11-03 · Ketik "Kantin TULT" → titik Kantin TULT tampil. */
    public function test_tc_11_03_cari_lokasi_berdasarkan_nama(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta');
            $this->tungguJumlahMarker($browser, 6);

            $browser->type('#cari-lokasi', 'Kantin TULT');
            $this->tungguJumlahMarker($browser, 1);

            $browser->assertSeeIn('#daftar-lokasi', 'Kantin TULT')
                ->assertDontSeeIn('#daftar-lokasi', 'Gedung A2');
        });
    }

    /** TC-11-04 · Klik marker A2 → popup nama, kode A2, kategori diterima. */
    public function test_tc_11_04_klik_marker_menampilkan_ringkasan(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta');
            $this->tungguJumlahMarker($browser, 6);

            // Kode A2 dipakai sebagai kata kunci agar marker A2 satu-satunya di peta.
            $browser->type('#cari-lokasi', 'A2');
            $this->tungguJumlahMarker($browser, 1);

            $browser->click(self::MARKER)
                ->waitFor('.leaflet-popup-content')
                ->assertSeeIn('.leaflet-popup-content', 'Gedung A2')
                ->assertSeeIn('.leaflet-popup-content', 'A2')
                ->assertSeeIn('.leaflet-popup-content', 'Kategori: Kertas, Plastik')
                ->assertSeeIn('.leaflet-popup-content', 'Lihat detail');
        });
    }

    /** TC-11-05 · Titik B1 berstatus Nonaktif → B1 tidak tampil. */
    public function test_tc_11_05_titik_nonaktif_tidak_tampil(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta');
            $this->tungguJumlahMarker($browser, 6);

            $browser->assertDontSeeIn('#daftar-lokasi', 'Lab B1');

            // Dicari langsung pun B1 tetap tidak muncul.
            $browser->type('#cari-lokasi', 'B1');
            $this->tungguJumlahMarker($browser, 0);
            $browser->assertSeeIn('#jumlah-lokasi', '0');
        });
    }

    /** TC-11-06 · Ketik "Gedung XYZ" → pesan lokasi tidak ditemukan. */
    public function test_tc_11_06_pencarian_tanpa_hasil(): void
    {
        $this->siapkanTitik();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pengguna())
                ->visit('/peta');
            $this->tungguJumlahMarker($browser, 6);

            $browser->type('#cari-lokasi', 'Gedung XYZ');
            $this->tungguJumlahMarker($browser, 0);

            // Teks pesan kosong di halaman PBI-11 (resources/views/lokasi/index.blade.php).
            $browser->waitForTextIn('#daftar-lokasi', 'Lokasi belum tersedia untuk pilihan ini.')
                ->assertSeeIn('#jumlah-lokasi', '0');
        });
    }

    /**
     * 6 titik aktif (A1–A5 dan Kantin TULT) + 1 titik nonaktif (B1).
     * Plastik diterima di A2, A3, Kantin TULT; Kertas di A1, A2; Organik di A4, A5.
     */
    private function siapkanTitik(): void
    {
        $plastik = $this->kategoriPlastik()->id_kategori;
        $kertas = KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Kertas'],
            ['kode' => 'KRT', 'warna_label' => '#f59e0b', 'status' => 'aktif'],
        )->id_kategori;
        $organik = KategoriSampah::firstOrCreate(
            ['nama_kategori' => 'Organik'],
            ['kode' => 'ORG', 'warna_label' => '#22c55e', 'status' => 'aktif'],
        )->id_kategori;

        $titik = [
            ['A1', 'Rektorat A1', [$kertas], 'aktif'],
            ['A2', 'Gedung A2', [$plastik, $kertas], 'aktif'],
            ['A3', 'Perpustakaan A3', [$plastik], 'aktif'],
            ['A4', 'Taman A4', [$organik], 'aktif'],
            ['A5', 'Masjid A5', [$organik], 'aktif'],
            ['TULT', 'Kantin TULT', [$plastik], 'aktif'],
            ['B1', 'Lab B1', [$plastik], 'nonaktif'],
        ];

        foreach ($titik as $i => [$kode, $nama, $kategori, $status]) {
            LokasiTempatSampah::factory()->create([
                'kode_titik' => $kode,
                'nama_lokasi' => $nama,
                'status' => $status,
                'latitude' => -6.9740 - ($i * 0.0004),
                'longitude' => 107.6300 + ($i * 0.0004),
            ])->kategori()->sync($kategori);
        }
    }

    /** Menunggu sampai jumlah marker di peta sama dengan $jumlah (data dimuat lewat fetch JSON). */
    private function tungguJumlahMarker(Browser $browser, int $jumlah): void
    {
        $browser->waitUntil(
            "document.querySelectorAll('".self::MARKER."').length === {$jumlah}"
            ." && document.getElementById('jumlah-lokasi').textContent.trim() === '{$jumlah}'",
            10,
        );
    }
}
