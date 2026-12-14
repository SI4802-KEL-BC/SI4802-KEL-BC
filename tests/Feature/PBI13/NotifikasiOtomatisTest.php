<?php

namespace Tests\Feature\PBI13;

use App\Models\KategoriSampah;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Notifikasi flash semua modul ditampilkan satu kali oleh layout utama dan hilang sendiri (5 detik)
 * lewat atribut data-notifikasi.
 */
class NotifikasiOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_notifikasi_berhasil_tampil_sekali_dan_hilang_sendiri(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $html = $this->actingAs($admin)->withSession(['status' => 'Status kategori berhasil diperbarui.'])
            ->get(route('kategori.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Status kategori berhasil diperbarui.'));
        $this->assertMatchesRegularExpression('#<div role="status" data-notifikasi[^>]*>.*?Status kategori berhasil diperbarui\.#s', $html);
        $this->assertStringContainsString('data-tutup-notifikasi', $html);
        $this->assertStringContainsString('parseInt(el.dataset.notifikasi, 10) || 5000', $html);
    }

    public function test_flash_success_dan_error_dari_modul_lain_juga_ikut(): void
    {
        $admin = Pengguna::factory()->admin()->create();

        $html = $this->actingAs($admin)->withSession(['success' => 'Jadwal berhasil disimpan.', 'error' => 'Gagal memuat data.'])
            ->get(route('admin.schedules.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Jadwal berhasil disimpan.'));
        $this->assertMatchesRegularExpression('#<div role="alert" data-notifikasi[^>]*>.*?Gagal memuat data\.#s', $html);
    }

    public function test_alur_nyata_menonaktifkan_kategori_memunculkan_notifikasi_otomatis(): void
    {
        $admin = Pengguna::factory()->admin()->create();
        $kategori = KategoriSampah::create(['nama_kategori' => 'Logam', 'kode' => 'LOG', 'status' => 'aktif']);

        $this->actingAs($admin)->followingRedirects()
            ->post(route('kategori.toggle', $kategori))
            ->assertOk()
            ->assertSee('data-notifikasi', false)
            ->assertSee('Status kategori berhasil diperbarui.');
    }
}
