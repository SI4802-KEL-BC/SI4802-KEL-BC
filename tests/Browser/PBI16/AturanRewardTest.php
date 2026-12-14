<?php

namespace Tests\Browser\PBI16;

use App\Models\AturanReward;
use App\Models\KategoriSampah;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-39 · PBI-16 CRUD Aturan Reward Point — test browser (Chrome).
 * Method test_tc_16_xx mengikuti test case di dokumen (TC-16-01 s.d. TC-16-13).
 */
class AturanRewardTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-16-02 · Tambah aturan Penambahan → tersimpan Aktif dan muncul di tabel. */
    public function test_tc_16_02_tambah_aturan_penambahan(): void
    {
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Kertas']);
        $namaAturan = 'Reward Kertas Dusk';

        $this->browse(function (Browser $browser) use ($kategori, $namaAturan): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward')
                ->assertSee('Aturan Reward Point')
                ->assertSee('Belum ada aturan reward')
                ->visit('/admin/aturan-reward?tambah=1')
                ->assertSee('Tambah Aturan')
                ->type('nama_aturan', $namaAturan)
                ->select('id_kategori', (string) $kategori->id_kategori)
                ->type('nilai_poin', '25')
                ->select('satuan', 'per item')
                ->type('batas_per_hari', '50')
                ->type('berlaku_mulai', '2026-09-01')
                ->press('Simpan Aturan')
                ->waitForText('Aturan reward berhasil ditambahkan.')
                ->assertSee($namaAturan)
                ->assertSee('RWD-01');
        });

        $this->assertDatabaseHas('aturan_reward', [
            'nama_aturan' => $namaAturan,
            'id_kategori' => $kategori->id_kategori,
            'poin_per_satuan' => 25,
            'status' => 'aktif',
        ]);
    }

    /** TC-16-04 · Ubah aturan (nilai poin, satuan) → perubahan tersimpan. */
    public function test_tc_16_04_ubah_aturan_reward(): void
    {
        $aturan = AturanReward::factory()->create();

        $this->browse(function (Browser $browser) use ($aturan): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward?edit='.$aturan->id_aturan)
                ->assertSee('Edit Aturan: '.$aturan->kode_aturan)
                ->type('nama_aturan', 'Reward Revisi Dusk')
                ->click('label:has(input[value="Pengurangan"])')
                ->type('nilai_poin', '15')
                ->select('satuan', 'per kg')
                ->press('Simpan Aturan')
                ->waitForText('Aturan reward berhasil diperbarui.')
                ->assertSee('Reward Revisi Dusk');
        });

        $this->assertSame('Reward Revisi Dusk', $aturan->fresh()->nama_aturan);
        $this->assertSame('per kg', $aturan->fresh()->satuan);
    }

    /** TC-16-05 · Klik Nonaktifkan → status Nonaktif, data tidak terhapus. */
    public function test_tc_16_05_nonaktifkan_aturan(): void
    {
        $aturan = AturanReward::factory()->create();

        $this->browse(function (Browser $browser): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward')
                ->press('Nonaktifkan')
                ->waitForText('Status aturan reward berhasil diperbarui.')
                ->assertSee('Nonaktif')
                ->assertSee('Aktifkan');
        });

        $this->assertSame('nonaktif', $aturan->fresh()->status);
    }

    /** TC-16-09 · Nilai poin 0 → ditolak dengan pesan, data tidak tersimpan. */
    public function test_tc_16_09_nilai_poin_tidak_valid(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward?tambah=1')
                ->type('nama_aturan', 'Reward Tidak Valid')
                ->type('nilai_poin', '0')
                ->script("document.querySelector('input[name=nilai_poin]').removeAttribute('min')");

            $browser->press('Simpan Aturan')
                ->waitForText('Nilai poin harus lebih besar dari 0.')
                ->assertSee('Tambah Aturan');
        });

        $this->assertDatabaseMissing('aturan_reward', ['nama_aturan' => 'Reward Tidak Valid']);
    }

    /** TC-16-01 · Admin membuka /admin/aturan-reward → tabel menampilkan aturan dengan nilai dan status. */
    public function test_tc_16_01_melihat_daftar_aturan_reward(): void
    {
        $aturan = AturanReward::factory()->create([
            'kode_aturan' => 'RWD-16',
            'nama_aturan' => 'Pemilahan Plastik',
            'status' => 'aktif',
        ]);

        $this->browse(function (Browser $browser) use ($aturan): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward')
                ->assertSee($aturan->kode_aturan)
                ->assertSee('Pemilahan Plastik')
                ->assertSee('Aktif')
                ->assertSee('Edit');
        });
    }

    /** TC-16-03 · Tambah aturan Pengurangan "Koreksi salah kategori" nilai 10 → tersimpan. */
    public function test_tc_16_03_tambah_aturan_pengurangan(): void
    {
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Kertas']);

        $this->browse(function (Browser $browser) use ($kategori): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward?tambah=1')
                ->type('nama_aturan', 'Koreksi salah kategori')
                ->click('label:has(input[value="Pengurangan"])')
                ->select('id_kategori', (string) $kategori->id_kategori)
                ->type('nilai_poin', '10')
                ->select('satuan', 'flat')
                ->type('berlaku_mulai', '2026-09-01')
                ->press('Simpan Aturan')
                ->waitForText('Aturan reward berhasil ditambahkan.')
                ->assertSee('Koreksi salah kategori');
        });

        $this->assertDatabaseHas('aturan_reward', [
            'nama_aturan' => 'Koreksi salah kategori',
            'jenis_aturan' => 'Pengurangan',
        ]);
    }

    /** TC-16-06 · Klik Aktifkan pada aturan Nonaktif → status Aktif. */
    public function test_tc_16_06_aktifkan_kembali_aturan(): void
    {
        $aturan = AturanReward::factory()->create(['status' => 'nonaktif']);

        $this->browse(function (Browser $browser) use ($aturan): void {
            $browser->loginAs($this->admin())
                ->visit('/admin/aturan-reward')
                ->assertSee($aturan->kode_aturan)
                ->press('Aktifkan')
                ->waitForText('Status aturan reward berhasil diperbarui.')
                ->assertSee('Nonaktifkan');
        });

        $this->assertSame('aktif', $aturan->fresh()->status);
    }

    /** TC-16-13 · Tanpa login → redirect login; user biasa → 403. */
    public function test_tc_16_13_akses_tanpa_login_atau_user_biasa(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/admin/aturan-reward')
                ->assertPathIs('/login');

            $browser->loginAs($this->pengguna())
                ->visit('/admin/aturan-reward')
                ->assertSee('403');
        });
    }
}
