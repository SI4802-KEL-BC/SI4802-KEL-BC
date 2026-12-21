<?php

namespace Tests\Browser\PBI05;

use App\Models\KategoriSampah;
use App\Models\PanduanPemilahan;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-28 · PBI-5 Melihat Panduan Pemilahan Sampah — test browser (Chrome).
 * Method test_tc_pnd_xx mengikuti test case di dokumen (TC-PND-01 s.d. TC-PND-05).
 */
class PanduanPemilahanTest extends DuskTestCase
{
    use DatabaseTruncation;

    /** TC-PND-01 · Menu Panduan dari beranda → daftar panduan per kategori aktif tampil. */
    public function test_tc_pnd_01_menu_panduan_menampilkan_daftar_kategori(): void
    {
        $plastik = $this->kategori('Plastik', 'PLS');
        $organik = $this->kategori('Organik', 'ORG');
        $this->panduan($plastik, 'Memilah botol plastik', 'memilah-botol-plastik', 'Bilas lalu remas botol.');
        $this->panduan($organik, 'Memilah sisa makanan', 'memilah-sisa-makanan', 'Tiriskan sisa makanan.');

        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->clickLink('Panduan')
                ->waitForLocation('/panduan')
                ->assertSee('Panduan Pemilahan Sampah')
                ->assertSee('Plastik')
                ->assertSee('Organik')
                ->assertSee('Ringkasan Memilah botol plastik')
                ->assertSee('Ringkasan Memilah sisa makanan');
        });
    }

    /** TC-PND-02 · Detail kategori Plastik → hanya panduan Plastik yang tampil. */
    public function test_tc_pnd_02_pengguna_membuka_detail_instruksi_kategori(): void
    {
        $plastik = $this->kategori('Plastik', 'PLS');
        $this->panduan($plastik, 'Memilah botol plastik', 'memilah-botol-plastik', 'Bilas botol, lepas label, lalu remas.');
        $this->panduan($this->kategori('Organik', 'ORG'), 'Memilah sisa makanan', 'memilah-sisa-makanan', 'Tiriskan sisa makanan.');

        $this->browse(function (Browser $browser) use ($plastik) {
            $browser->visit('/panduan')
                ->with('[data-guide-card][data-search*="plastik"]', function (Browser $card) {
                    $card->clickLink('Lihat detail kategori');
                })
                ->waitForLocation('/panduan/kategori/'.$plastik->id_kategori)
                ->assertSee('Plastik')
                ->assertSee('Bilas botol, lepas label, lalu remas.')
                ->assertDontSee('Tiriskan sisa makanan.');
        });
    }

    /** TC-PND-03 · /panduan tanpa data → "Panduan belum tersedia" + tombol Muat Ulang. */
    public function test_tc_pnd_03_daftar_tanpa_data_menampilkan_pesan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan')
                ->assertSee('Panduan belum tersedia')
                ->assertSee('Muat Ulang');
        });
    }

    /** TC-PND-04 · Kategori aktif tanpa panduan → nama dan cara penanganan tetap tampil. */
    public function test_tc_pnd_04_kategori_aktif_tanpa_panduan_tetap_tampil(): void
    {
        $kategori = $this->kategori('Plastik', 'PLS');
        $kategori->update([
            'deskripsi' => 'Kemasan dan barang berbahan plastik.',
            'karakteristik' => 'Botol minum, gelas plastik, sedotan',
            'cara_penanganan' => 'Kosongkan isi, bilas, lalu keringkan.',
        ]);

        $this->browse(function (Browser $browser) use ($kategori) {
            $browser->visit('/panduan')
                ->assertSee('Plastik')
                ->assertSee('Botol minum')
                ->with('[data-guide-card][data-search*="plastik"]', function (Browser $card) {
                    $card->clickLink('Lihat detail kategori');
                })
                ->waitForLocation('/panduan/kategori/'.$kategori->id_kategori)
                ->assertSee('Kosongkan isi, bilas, lalu keringkan.')
                ->assertSee('Botol minum');
        });
    }

    /** TC-PND-05 · Kategori Kertas nonaktif → tidak muncul di /panduan; detailnya 404 "Kategori tidak ditemukan". */
    public function test_tc_pnd_05_kategori_nonaktif_tidak_muncul_di_panduan(): void
    {
        $this->kategori('Plastik', 'PLS');
        $kertas = $this->kategori('Kertas', 'KRT', 'nonaktif');

        $this->browse(function (Browser $browser) use ($kertas) {
            $browser->visit('/panduan')
                ->assertSee('Plastik')
                ->assertPresent('[data-guide-card][data-search*="plastik"]')
                ->assertMissing('[data-guide-card][data-search*="kertas"]')
                // Server menjawab 404 dengan halaman "Kategori tidak ditemukan".
                ->visit('/panduan/kategori/'.$kertas->id_kategori)
                ->assertSee('Kategori tidak ditemukan');
        });
    }

    /** Tambahan · Pencarian kategori di halaman panduan. */
    public function test_pencarian_kategori_dapat_dilakukan_dari_halaman_panduan(): void
    {
        $this->kategori('Plastik', 'PLS');
        $this->kategori('Organik', 'ORG');

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan')
                ->type('input[type=search]', 'plastik')
                ->assertScript("document.querySelector('[data-guide-card][data-search*=plastik]').style.display !== 'none'")
                ->assertScript("document.querySelector('[data-guide-card][data-search*=organik]').style.display === 'none'");
        });
    }

    /** Tambahan · Membuka satu topik panduan lewat slug. */
    public function test_pengguna_membuka_detail_instruksi_panduan(): void
    {
        $kategori = $this->kategori('Plastik', 'PLS');
        $this->panduan($kategori, 'Memilah botol plastik', 'memilah-botol-plastik', 'Bilas botol lalu remas.');

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan/memilah-botol-plastik')
                ->assertSee('Memilah botol plastik')
                ->assertSee('Bilas botol lalu remas.');
        });
    }

    private function kategori(string $nama, string $kode, string $status = 'aktif'): KategoriSampah
    {
        return KategoriSampah::create([
            'nama_kategori' => $nama,
            'kode' => $kode,
            'warna_label' => '#3b82f6',
            'status' => $status,
        ]);
    }

    private function panduan(KategoriSampah $kategori, string $judul, string $slug, string $langkah): PanduanPemilahan
    {
        return PanduanPemilahan::create([
            'id_kategori' => $kategori->id_kategori,
            'judul' => $judul,
            'slug' => $slug,
            'ringkasan' => 'Ringkasan '.$judul,
            'langkah_pemilahan' => $langkah,
            'status' => 'aktif',
        ]);
    }
}
