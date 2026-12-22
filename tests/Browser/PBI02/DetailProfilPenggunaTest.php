<?php

namespace Tests\Browser\PBI02;

use App\Models\AktivitasPemilahan;
use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-25 · PBI-2 Melihat Detail Profil Pengguna — test browser (Chrome).
 * Method test_tc_p02_xx mengikuti tabel test case PBI-2 di docs/Jira_PBI_1-18_PilahKu.md.
 */
class DetailProfilPenggunaTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    /** TC-P02-01 · Pengguna login dan membuka Profil Saya → nama, NIM/NIP, email kampus, prodi, dan info lain tampil. */
    public function test_tc_p02_01_pengguna_login_melihat_detail_profilnya(): void
    {
        $pengguna = $this->pengguna([
            'nama_lengkap' => 'Pemilik Profil',
            'nama_panggilan' => 'Pemilik',
            'peran' => 'Mahasiswa',
            'nim_nip' => '12345678',
            'email_kampus' => 'pemilik@kampus.ac.id',
            'program_studi' => 'Sistem Informasi',
            'no_hp' => '08123456789',
            'status_akun' => 'aktif',
        ]);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile')
                ->assertSee('Pemilik Profil')
                ->assertSee('Nama panggilan: Pemilik')
                ->assertSee('MAHASISWA')
                ->assertSee('12345678')
                ->assertSee('pemilik@kampus.ac.id')
                ->assertSee('Sistem Informasi')
                ->assertSee('08123456789')
                ->assertSee('Aktif')
                ->assertDontSee('Data profil belum dapat dimuat.');
        });
    }

    /** TC-P02-02 · 24 aktivitas, 19 terverifikasi, saldo 1.250 poin → ringkasan tampil sesuai data. */
    public function test_tc_p02_02_menampilkan_ringkasan_aktivitas_dan_saldo_poin(): void
    {
        $pengguna = $this->pengguna();
        AktivitasPemilahan::factory()->count(19)->terverifikasi()->create(['id_pengguna' => $pengguna->id_pengguna]);
        AktivitasPemilahan::factory()->count(5)->create(['id_pengguna' => $pengguna->id_pengguna]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pengguna->id_pengguna, 'jenis' => 'Perolehan', 'jumlah_poin' => 1500]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pengguna->id_pengguna, 'jenis' => 'Penukaran', 'jumlah_poin' => 250]);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile');

            $this->assertSame('24', $this->nilaiRingkasan($browser, 'Total Aktivitas Pemilahan'));
            $this->assertSame('19', $this->nilaiRingkasan($browser, 'Aktivitas Terverifikasi'));
            $this->assertSame('1,250 poin', $this->nilaiRingkasan($browser, 'Saldo Reward Point'));
        });
    }

    /** TC-P02-03 · Pengguna belum punya aktivitas → profil tetap tampil, ringkasan bernilai 0. */
    public function test_tc_p02_03_profil_tanpa_aktivitas_menampilkan_ringkasan_nol(): void
    {
        $pengguna = $this->pengguna(['nama_lengkap' => 'Pengguna Baru']);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile')
                ->assertSee('Pengguna Baru')
                ->assertDontSee('Data profil belum dapat dimuat.');

            $this->assertSame('0', $this->nilaiRingkasan($browser, 'Total Aktivitas Pemilahan'));
            $this->assertSame('0', $this->nilaiRingkasan($browser, 'Aktivitas Terverifikasi'));
            $this->assertSame('0 poin', $this->nilaiRingkasan($browser, 'Saldo Reward Point'));
        });
    }

    /**
     * TC-P02-04 · Data profil gagal diambil → pesan kesalahan dan tombol Muat Ulang tampil.
     * Tabel pengguna tidak bisa dimatikan tanpa ikut memutus login, jadi kegagalan dibuat pada
     * pengambilan data halaman profil (tabel aktivitas_pemilahan disembunyikan sementara).
     * Setelah tabel kembali, tombol Muat Ulang memuat profil dengan normal.
     */
    public function test_tc_p02_04_kegagalan_memuat_data_profil_menampilkan_pesan_dan_muat_ulang(): void
    {
        $pengguna = $this->pengguna(['nama_lengkap' => 'Pemilik Profil']);

        $this->denganTabelHilang('aktivitas_pemilahan', function () use ($pengguna) {
            $this->browse(function (Browser $browser) use ($pengguna) {
                $browser->loginAs($pengguna)
                    ->visit('/profile')
                    ->assertSee('Data profil belum dapat dimuat.')
                    ->assertSeeLink('Muat Ulang');
            });
        });

        // Tabel sudah kembali: Muat Ulang menampilkan profil tanpa pesan kesalahan.
        $this->browse(function (Browser $browser) {
            $browser->clickLink('Muat Ulang')
                ->assertPathIs('/profile')
                ->assertSee('Pemilik Profil')
                ->assertDontSee('Data profil belum dapat dimuat.');
        });
    }

    /** TC-P02-05 · Data transaksi poin gagal diambil → info kegagalan tampil, nilai tidak valid tidak ditampilkan. */
    public function test_tc_p02_05_kegagalan_memuat_aktivitas_atau_transaksi(): void
    {
        $pengguna = $this->pengguna();
        AktivitasPemilahan::factory()->count(3)->terverifikasi()->create(['id_pengguna' => $pengguna->id_pengguna]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pengguna->id_pengguna, 'jenis' => 'Perolehan', 'jumlah_poin' => 777]);

        $this->denganTabelHilang('transaksi_poin', function () use ($pengguna) {
            $this->browse(function (Browser $browser) use ($pengguna) {
                $browser->loginAs($pengguna)
                    ->visit('/profile')
                    ->assertSee('Data profil belum dapat dimuat.')
                    ->assertSeeLink('Muat Ulang')
                    // Ringkasan sebagian (3 aktivitas) tidak ditampilkan, saldo juga tidak.
                    ->assertDontSee('777');

                $this->assertSame('0', $this->nilaiRingkasan($browser, 'Total Aktivitas Pemilahan'));
                $this->assertSame('0 poin', $this->nilaiRingkasan($browser, 'Saldo Reward Point'));
            });
        });
    }

    /** Angka pada kartu ringkasan yang labelnya $label (elemen setelah label). */
    private function nilaiRingkasan(Browser $browser, string $label): string
    {
        $nilai = $browser->script(
            "const p = [...document.querySelectorAll('p')].find(el => el.textContent.trim() === ".json_encode($label).');'
            .' return p && p.nextElementSibling ? p.nextElementSibling.textContent.replace(/\s+/g, " ").trim() : null;'
        )[0];

        $this->assertNotNull($nilai, "Kartu ringkasan {$label} tidak ditemukan.");

        return $nilai;
    }

    /**
     * Menjalankan $aksi selama tabel $tabel "hilang" (diganti nama sementara), lalu selalu mengembalikannya.
     * Situs lokal membaca database yang sama (pilahku_dusk), jadi query-nya gagal seperti saat database bermasalah.
     */
    private function denganTabelHilang(string $tabel, callable $aksi): void
    {
        $cadangan = $tabel.'_dusk_off';
        Schema::rename($tabel, $cadangan);

        try {
            $aksi();
        } finally {
            Schema::rename($cadangan, $tabel);
        }
    }
}
