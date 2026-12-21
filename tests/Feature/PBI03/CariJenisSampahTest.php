<?php

namespace Tests\Feature\PBI03;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CariJenisSampahTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc_p03_01_mencari_jenis_sampah_dengan_keyword_yang_sesuai(): void
    {
        $jenis = $this->buatJenisSampah();

        $this->get(route('panduan.index', ['keyword' => 'kulit pisang']))
            ->assertOk()
            ->assertSee($jenis->nama_jenis)
            ->assertSee(route('panduan.jenis', $jenis->id_jenis));
    }

    public function test_tc_p03_02_memilih_hasil_menampilkan_kategori_dan_cara_penanganan(): void
    {
        $jenis = $this->buatJenisSampah();

        $this->get(route('panduan.jenis', $jenis->id_jenis))
            ->assertOk()
            ->assertSee('Kulit Pisang')
            ->assertSee('Organik')
            ->assertSee('Olah menjadi kompos.');
    }

    public function test_tc_p03_03_keyword_tidak_ditemukan_menampilkan_pesan(): void
    {
        $this->get(route('panduan.index', ['keyword' => 'sampah tidak dikenal 1234']))
            ->assertOk()
            ->assertSee('Jenis sampah tidak ditemukan');
    }

    public function test_tc_p03_04_pengguna_dapat_mencari_ulang_dengan_keyword_berbeda(): void
    {
        $jenis = $this->buatJenisSampah();

        $this->get(route('panduan.index', ['keyword' => 'sampah tidak dikenal 1234']))
            ->assertOk()
            ->assertSee('Jenis sampah tidak ditemukan');

        $this->get(route('panduan.index', ['keyword' => 'kulit pisang']))
            ->assertOk()
            ->assertSee($jenis->nama_jenis);
    }

    public function test_tc_p03_05_keyword_kosong_meminta_pengguna_mengisi_keyword(): void
    {
        $this->from(route('panduan.index'))
            ->followingRedirects()
            ->get(route('panduan.index', ['keyword' => '']))
            ->assertOk()
            ->assertSee('Masukkan nama atau kata kunci sampah terlebih dahulu.');
    }

    public function test_hasil_pencarian_mengecualikan_jenis_tidak_diterima_dan_kategori_nonaktif(): void
    {
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Organik']);
        JenisSampah::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_jenis' => 'Kulit Pisang Ditolak',
            'diterima' => false,
        ]);
        $kategoriNonaktif = KategoriSampah::factory()->create(['status' => 'nonaktif']);
        JenisSampah::factory()->create([
            'id_kategori' => $kategoriNonaktif->id_kategori,
            'nama_jenis' => 'Kulit Pisang Nonaktif',
        ]);

        $this->get(route('panduan.index', ['keyword' => 'kulit pisang']))
            ->assertOk()
            ->assertDontSee('Kulit Pisang Ditolak')
            ->assertDontSee('Kulit Pisang Nonaktif');
    }

    private function buatJenisSampah(): JenisSampah
    {
        $kategori = KategoriSampah::factory()->create([
            'nama_kategori' => 'Organik',
            'deskripsi' => 'Sampah yang mudah terurai.',
            'karakteristik' => 'Berasal dari bahan alami.',
            'cara_penanganan' => 'Olah menjadi kompos.',
        ]);

        return JenisSampah::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_jenis' => 'Kulit Pisang',
            'diterima' => true,
        ]);
    }
}
