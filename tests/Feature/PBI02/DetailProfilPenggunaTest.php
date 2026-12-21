<?php

namespace Tests\Feature\PBI02;

use App\Models\AktivitasPemilahan;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DetailProfilPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tc_p02_01_pengguna_login_melihat_detail_profilnya(): void
    {
        $pengguna = Pengguna::factory()->create([
            'nama_lengkap' => 'Pemilik Profil',
            'nama_panggilan' => 'Pemilik',
            'peran' => 'Mahasiswa',
            'nim_nip' => '12345678',
            'email_kampus' => 'pemilik@kampus.ac.id',
            'program_studi' => 'Sistem Informasi',
            'no_hp' => '08123456789',
            'foto_profil' => 'profil/pemilik.jpg',
            'status_akun' => 'aktif',
            'tanggal_bergabung' => '2026-01-15',
        ]);

        $this->actingAs($pengguna)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Pemilik Profil')
            ->assertSee('Pemilik')
            ->assertSee('MAHASISWA')
            ->assertSee('12345678')
            ->assertSee('pemilik@kampus.ac.id')
            ->assertSee('Sistem Informasi')
            ->assertSee('08123456789')
            ->assertSee('profil/pemilik.jpg')
            ->assertSee('Aktif')
            ->assertSee('2026');
    }

    public function test_tc_p02_02_menampilkan_ringkasan_24_aktivitas_19_terverifikasi_dan_1250_poin(): void
    {
        $pengguna = Pengguna::factory()->create();
        AktivitasPemilahan::factory()->count(19)->terverifikasi()->create(['id_pengguna' => $pengguna->id_pengguna]);
        AktivitasPemilahan::factory()->count(5)->create(['id_pengguna' => $pengguna->id_pengguna]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pengguna->id_pengguna, 'jenis' => 'Perolehan', 'jumlah_poin' => 1500]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pengguna->id_pengguna, 'jenis' => 'Penukaran', 'jumlah_poin' => 250]);

        $this->actingAs($pengguna)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('24')
            ->assertSee('19')
            ->assertSee('1,250');
    }

    public function test_tc_p02_03_profil_tanpa_aktivitas_menampilkan_ringkasan_nol(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Total Aktivitas Pemilahan')
            ->assertSee('Aktivitas Terverifikasi')
            ->assertSee('Saldo Reward Point')
            ->assertSee('0');
    }

    public function test_tc_p02_04_kegagalan_memuat_data_profil_menampilkan_pesan_dan_tombol_muat_ulang(): void
    {
        $pengguna = Pengguna::factory()->create();
        Schema::drop('pengguna');

        $this->actingAs($pengguna)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Data profil belum dapat dimuat.')
            ->assertSee('Muat Ulang')
            ->assertSee(route('profil.show'));
    }

    public function test_tc_p02_05_kegagalan_memuat_aktivitas_atau_transaksi_menampilkan_pesan_dan_tombol_muat_ulang(): void
    {
        $pengguna = Pengguna::factory()->create();
        Schema::drop('transaksi_poin');

        $this->actingAs($pengguna)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Data profil belum dapat dimuat.')
            ->assertSee('Muat Ulang');
    }

    public function test_pengguna_hanya_melihat_ringkasan_aktivitas_dan_poin_miliknya(): void
    {
        $pemilik = Pengguna::factory()->create();
        $penggunaLain = Pengguna::factory()->create();
        AktivitasPemilahan::factory()->count(2)->terverifikasi()->create(['id_pengguna' => $pemilik->id_pengguna]);
        AktivitasPemilahan::factory()->count(7)->terverifikasi()->create(['id_pengguna' => $penggunaLain->id_pengguna]);
        TransaksiPoin::factory()->create(['id_pengguna' => $pemilik->id_pengguna, 'jenis' => 'Perolehan', 'jumlah_poin' => 100]);
        TransaksiPoin::factory()->create(['id_pengguna' => $penggunaLain->id_pengguna, 'jenis' => 'Perolehan', 'jumlah_poin' => 900]);

        // Dicek lewat data view: teks "900" selalu ada di halaman sebagai kelas warna text-slate-900.
        $this->actingAs($pemilik)->get(route('profil.show'))
            ->assertOk()
            ->assertViewHas('ringkasan', fn (array $r) => $r['total'] === 2)
            ->assertViewHas('saldoPoin', 100);
    }

    public function test_pengguna_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('profil.show'))->assertRedirect(route('login'));
    }
}
