<?php

namespace Tests\Browser\PBI01;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/**
 * SCRUM-24 · PBI-1 CRUD Profil Pengguna — test browser (Chrome).
 * Method test_tc_p01_xx mengikuti test case di dokumen (TC-P01-01 s.d. TC-P01-06);
 * method lain menguji login/keluar yang dipakai semua halaman.
 */
class LoginTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    public function test_pengguna_masuk_dengan_email_dan_kata_sandi(): void
    {
        $pengguna = $this->pengguna(['email_kampus' => 'dusk@student.test']);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->visit('/login')
                ->assertSee('Masuk ke akunmu')
                ->assertDontSee('(dev)')
                ->type('email', 'dusk@student.test')
                ->type('kata_sandi', self::SANDI)
                ->press('Masuk')
                ->waitForLocation('/pindai')
                ->assertSee('Pindai QR Tong Sampah')
                ->assertSee($pengguna->nama_lengkap);
        });
    }

    public function test_admin_diarahkan_ke_verifikasi_manual(): void
    {
        $this->admin(['email_kampus' => 'admin@dusk.test']);

        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'admin@dusk.test')
                ->type('kata_sandi', self::SANDI)
                ->press('Masuk')
                ->waitForLocation('/admin/verifikasi')
                ->assertSee('Verifikasi Manual');
        });
    }

    public function test_kata_sandi_salah_menampilkan_pesan(): void
    {
        $this->pengguna(['email_kampus' => 'dusk@student.test']);

        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->type('email', 'dusk@student.test')
                ->type('kata_sandi', 'salah-sandi')
                ->press('Masuk')
                ->waitForText('Email atau kata sandi salah.')
                ->assertPathIs('/login')
                ->assertInputValue('email', 'dusk@student.test');
        });
    }

    public function test_halaman_wajib_login_mengarah_ke_login_lalu_kembali(): void
    {
        $this->pengguna(['email_kampus' => 'dusk@student.test']);

        $this->browse(function (Browser $browser) {
            $browser->visit('/aktivitas')
                ->assertPathIs('/login')
                ->type('email', 'dusk@student.test')
                ->type('kata_sandi', self::SANDI)
                ->press('Masuk')
                ->waitForLocation('/aktivitas')
                ->assertSee('Aktivitas Saya');
        });
    }

    public function test_keluar_dari_sidebar(): void
    {
        $pengguna = $this->pengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/pindai')
                ->press('Keluar')
                ->waitForLocation('/login')
                ->assertSee('Kamu sudah keluar.')
                ->visit('/pindai')
                ->assertPathIs('/login');
        });
    }

    /** TC-P01-01 · Registrasi akun dengan data valid → akun dibuat dan bisa dipakai masuk. */
    public function test_tc_p01_01_registrasi_akun_dengan_data_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->clickLink('Daftar')
                ->waitForLocation('/register')
                ->type('nama_lengkap', 'Nadia Putri')
                ->type('nim_nip', '102022400017')
                ->type('email_kampus', 'nadia@student.test')
                ->type('program_studi', 'S1 Sistem Informasi')
                ->type('kata_sandi', 'rahasia123')
                ->type('kata_sandi_confirmation', 'rahasia123')
                ->press('Daftar')
                ->waitForLocation('/login')
                ->assertSee('Akun berhasil dibuat. Silakan masuk.')
                ->type('email', 'nadia@student.test')
                ->type('kata_sandi', 'rahasia123')
                ->press('Masuk')
                ->waitForLocation('/pindai');
        });

        $this->assertDatabaseHas('pengguna', ['nim_nip' => '102022400017', 'email_kampus' => 'nadia@student.test']);
    }

    /** TC-P01-04 · Nama lengkap dan email kampus dikosongkan → registrasi ditolak dengan pesan. */
    public function test_tc_p01_04_registrasi_dengan_data_tidak_lengkap(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')
                ->type('nim_nip', '102022400017')
                ->type('program_studi', 'S1 Sistem Informasi')
                ->type('kata_sandi', 'rahasia123')
                ->type('kata_sandi_confirmation', 'rahasia123')
                ->press('Daftar')
                ->waitForText('Nama lengkap wajib diisi.')
                ->assertSee('Email kampus wajib diisi.')
                ->assertPathIs('/register');
        });

        $this->assertDatabaseCount('pengguna', 0);
    }

    /** TC-P01-06 · Memilih Batal pada dialog nonaktifkan → status akun tetap Aktif. */
    public function test_tc_p01_06_membatalkan_konfirmasi_nonaktifkan_akun(): void
    {
        $pengguna = $this->pengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile/edit')
                ->type('konfirmasi', 'NONAKTIFKAN')
                ->type('password', self::SANDI)
                ->press('Konfirmasi Nonaktifkan')
                ->waitForDialog()
                ->dismissDialog()
                ->assertPathIs('/profile/edit');
        });

        $this->assertSame('aktif', $pengguna->fresh()->status_akun);
    }

    /** TC-P01-03 · Menonaktifkan akun dengan konfirmasi dan kata sandi → status Nonaktif. */
    public function test_tc_p01_03_menonaktifkan_akun_dengan_konfirmasi(): void
    {
        $pengguna = $this->pengguna();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile/edit')
                ->type('konfirmasi', 'NONAKTIFKAN')
                ->type('password', self::SANDI)
                ->press('Konfirmasi Nonaktifkan')
                ->waitForDialog()
                ->acceptDialog()
                ->waitForLocation('/login')
                ->assertSee('Akun berhasil dinonaktifkan.');
        });

        $this->assertSame('nonaktif', $pengguna->fresh()->status_akun);
    }

    /** TC-P01-02 · Mengubah nama panggilan dari "Nad" menjadi "Nadia" → profil tersimpan. */
    public function test_tc_p01_02_mengubah_profil_dengan_data_valid(): void
    {
        $pengguna = $this->pengguna(['nama_panggilan' => 'Nad']);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile/edit')
                ->clear('nama_panggilan')
                ->type('nama_panggilan', 'Nadia')
                ->press('Simpan Perubahan')
                ->waitForLocation('/profile')
                ->assertSee('Profil berhasil diperbarui!')
                ->assertSee('Nadia');
        });

        $this->assertSame('Nadia', $pengguna->fresh()->nama_panggilan);
    }

    /** TC-P01-05 · Nomor HP dengan format tidak sesuai → perubahan ditolak, diminta memperbaiki. */
    public function test_tc_p01_05_mengubah_profil_dengan_data_tidak_valid(): void
    {
        $pengguna = $this->pengguna(['no_hp' => '081234567890']);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/profile/edit')
                ->clear('no_hp')
                ->type('no_hp', 'nomor-hp')
                ->press('Simpan Perubahan')
                ->waitForText('Format nomor HP tidak valid.')
                ->assertPathIs('/profile/edit');
        });

        $this->assertSame('081234567890', $pengguna->fresh()->no_hp);
    }
}
