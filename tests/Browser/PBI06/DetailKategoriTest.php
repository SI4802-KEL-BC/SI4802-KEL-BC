<?php

namespace Tests\Browser\PBI06;

use App\Models\KategoriSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** PBI-06: melihat detail kategori sampah melalui GUI browser. */
class DetailKategoriTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_tc_det_01_pengguna_membuka_detail_kategori_tersedia(): void
    {
        $plastik = $this->kategori('Plastik', 'PLS');

        $this->browse(function (Browser $browser) use ($plastik): void {
            $browser->visit('/panduan')
                ->assertSee('Plastik')
                ->with('[data-guide-card][data-search*="plastik"]', function (Browser $card): void {
                    $card->clickLink('Lihat detail kategori');
                })
                ->waitForLocation('/panduan/kategori/'.$plastik->id_kategori)
                ->assertSee('Sampah Plastik')
                ->assertSee('Kategori tersedia');
        });
    }

    public function test_tc_det_02_detail_kategori_tidak_ditemukan_dan_pengguna_kembali_ke_daftar(): void
    {
        $plastik = $this->kategori('Plastik', 'PLS');
        $this->kategori('Organik', 'ORG');

        $this->browse(function (Browser $browser): void {
            $browser->visit('/panduan/kategori/999999')
                ->assertSee('Kategori tidak ditemukan')
                ->assertSee('Kategori ini tidak tersedia atau sudah tidak aktif.')
                ->clickLink('Kembali ke daftar kategori')
                ->waitForLocation('/panduan')
                ->assertSee('Plastik')
                ->assertSee('Organik');
        });
    }

    private function kategori(string $nama, string $kode): KategoriSampah
    {
        return KategoriSampah::create([
            'nama_kategori' => $nama,
            'kode' => $kode,
            'warna_label' => '#3b82f6',
            'status' => 'aktif',
        ]);
    }
}
