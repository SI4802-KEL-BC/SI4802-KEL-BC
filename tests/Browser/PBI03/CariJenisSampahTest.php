<?php

namespace Tests\Browser\PBI03;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-26 · PBI-3 Mencari Jenis Sampah — test browser (Chrome).
 * Method test_tc_p03_xx mengikuti tabel test case PBI-3 di docs/Jira_PBI_1-18_PilahKu.md.
 */
class CariJenisSampahTest extends DuskTestCase
{
    use DatabaseTruncation;

    /** Formulir "Cari Jenis Sampah" di halaman Panduan Pemilahan. */
    private const FORM = 'section[aria-labelledby="searchJenisTitle"]';

    /** TC-P03-01 · Keyword "kulit pisang" → hasil "Kulit Pisang" tampil. */
    public function test_tc_p03_01_mencari_jenis_sampah_dengan_keyword_yang_sesuai(): void
    {
        $this->buatJenisSampah();

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan')
                ->assertSee('Cari Jenis Sampah');

            $this->cari($browser, 'kulit pisang');

            $browser->with(self::FORM, function (Browser $form) {
                $form->assertSeeLink('Kulit Pisang')
                    ->assertSee('Organik')
                    ->assertDontSee('Botol Plastik')
                    ->assertDontSee('Jenis sampah tidak ditemukan');
            });
        });
    }

    /** TC-P03-02 · Memilih hasil Kulit Pisang → kategori Organik dan cara pembuangan tampil. */
    public function test_tc_p03_02_memilih_hasil_menampilkan_kategori_dan_cara_pembuangan(): void
    {
        $jenis = $this->buatJenisSampah();

        $this->browse(function (Browser $browser) use ($jenis) {
            $browser->visit('/panduan');
            $this->cari($browser, 'kulit pisang');

            $browser->with(self::FORM, function (Browser $form) {
                $form->clickLink('Kulit Pisang');
            })
                ->waitForLocation('/panduan/jenis/'.$jenis->id_jenis)
                ->assertSeeIn('h1', 'Kulit Pisang')
                ->assertSee('Kategori Organik')
                ->assertSee('Cara pembuangan dan penanganan')
                ->assertSee('Olah menjadi kompos.')
                ->assertSee('Sampah yang mudah terurai.');
        });
    }

    /** TC-P03-03 · Keyword "sampah tidak dikenal 1234" → pesan "Jenis sampah tidak ditemukan". */
    public function test_tc_p03_03_keyword_tidak_ditemukan_menampilkan_pesan(): void
    {
        $this->buatJenisSampah();

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan');
            $this->cari($browser, 'sampah tidak dikenal 1234');

            $browser->assertSeeIn(self::FORM, 'Jenis sampah tidak ditemukan')
                ->assertDontSeeIn(self::FORM, 'Kulit Pisang');
        });
    }

    /** TC-P03-04 · Keyword gagal diganti menjadi "kulit pisang" → hasil "Kulit Pisang" tampil. */
    public function test_tc_p03_04_pencarian_ulang_dengan_keyword_yang_benar(): void
    {
        $this->buatJenisSampah();

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan');

            $this->cari($browser, 'sampah tidak dikenal 1234');
            $browser->assertSeeIn(self::FORM, 'Jenis sampah tidak ditemukan')
                // Keyword yang gagal tetap terisi supaya bisa langsung diperbaiki.
                ->assertInputValue('#keyword', 'sampah tidak dikenal 1234');

            $this->cari($browser, 'kulit pisang');
            $browser->assertSeeIn(self::FORM, 'Kulit Pisang')
                ->assertDontSeeIn(self::FORM, 'Jenis sampah tidak ditemukan');
        });
    }

    /** TC-P03-05 · Klik Cari tanpa keyword → sistem meminta keyword diisi dahulu. */
    public function test_tc_p03_05_pencarian_dengan_kolom_kosong(): void
    {
        $this->buatJenisSampah();

        $this->browse(function (Browser $browser) {
            $browser->visit('/panduan')
                ->clear('#keyword')
                ->click(self::FORM.' button[type="submit"]')
                // Kolom wajib diisi: browser menahan formulir, halaman tidak berpindah.
                ->assertQueryStringMissing('keyword');

            $this->assertTrue(
                $browser->script("return document.getElementById('keyword').validity.valueMissing;")[0],
                'Kolom keyword seharusnya ditandai wajib diisi oleh browser.',
            );

            // Bila keyword kosong tetap terkirim (mis. lewat URL), server juga meminta keyword diisi.
            $browser->visit('/panduan?keyword=')
                ->assertSeeIn(self::FORM, 'Masukkan nama atau kata kunci sampah terlebih dahulu.');
        });
    }

    /** Mengetik keyword di kolom pencarian lalu menekan Cari. */
    private function cari(Browser $browser, string $keyword): void
    {
        $browser->clear('#keyword')
            ->type('#keyword', $keyword)
            ->waitForReload(fn (Browser $b) => $b->click(self::FORM.' button[type="submit"]'), 10)
            ->assertQueryStringHas('keyword', $keyword);
    }

    /** Kulit Pisang (Organik, diterima) dan Botol Plastik sebagai pembanding. */
    private function buatJenisSampah(): JenisSampah
    {
        $organik = KategoriSampah::factory()->create([
            'nama_kategori' => 'Organik',
            'deskripsi' => 'Sampah yang mudah terurai.',
            'karakteristik' => 'Berasal dari bahan alami.',
            'cara_penanganan' => 'Olah menjadi kompos.',
            'status' => 'aktif',
        ]);
        $plastik = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik', 'status' => 'aktif']);

        JenisSampah::factory()->create([
            'id_kategori' => $plastik->id_kategori,
            'nama_jenis' => 'Botol Plastik',
            'diterima' => true,
        ]);

        return JenisSampah::factory()->create([
            'id_kategori' => $organik->id_kategori,
            'nama_jenis' => 'Kulit Pisang',
            'diterima' => true,
        ]);
    }
}
