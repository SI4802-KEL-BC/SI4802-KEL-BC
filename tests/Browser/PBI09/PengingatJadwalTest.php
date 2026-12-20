<?php

namespace Tests\Browser\PBI09;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use App\Models\Pengguna;
use App\Models\PengingatJadwal;
use App\Models\Schedule;
use App\Notifications\PengingatJadwalNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUji;
use Tests\DuskTestCase;

/** SCRUM-32 · PBI-9 Pengingat Jadwal — skenario pengguna diuji melalui browser. */
class PengingatJadwalTest extends DuskTestCase
{
    use DatabaseTruncation;
    use DataUji;

    private const TANGGAL = '2026-11-16';

    /** TC-PGT-01 · Pengingat terkirim saat waktu pengingat tiba. */
    public function test_tc_pgt_01_mengirim_pengingat_saat_waktunya_tiba(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna, 'jadwal' => $jadwal, 'pengingat' => $pengingat] = $this->buatPengingat();
        Notification::fake();

        Artisan::call('pengingat-jadwal:kirim');

        Notification::assertSentToTimes($pengguna, PengingatJadwalNotification::class, 1);
        Notification::assertSentTo(
            $pengguna,
            PengingatJadwalNotification::class,
            fn (PengingatJadwalNotification $notification, array $channels): bool => $notification->pengingat->is($pengingat)
                && $channels === ['mail'],
        );

        $this->browse(function (Browser $browser) use ($pengguna, $jadwal) {
            $browser->loginAs($pengguna)
                ->visit('/jadwal-pengangkutan?tanggal='.self::TANGGAL)
                ->assertSee('Plastik')
                ->assertSee('Kantin TULT - A2')
                ->assertSee(substr($jadwal->jam_angkut, 0, 5));
        });
    }

    /** TC-PGT-02 · Pengguna membuka notifikasi dan melihat info jadwal. */
    public function test_tc_pgt_02_pengguna_membuka_notifikasi_dan_melihat_info_jadwal(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna, 'pengingat' => $pengingat] = $this->buatPengingat();
        $notifikasi = new PengingatJadwalNotification($pengingat->load(['jadwal.category', 'jadwal.locations']));
        $isiNotifikasi = $notifikasi->toMail($pengguna)->render()->toHtml();

        $this->assertStringContainsString('Plastik', $isiNotifikasi);
        $this->assertStringContainsString('Kantin TULT - A2', $isiNotifikasi);
        $this->assertStringContainsString('07:00', $isiNotifikasi);
    }

    /** TC-PGT-03 · Pengguna menyimpan pengaturan, lalu menonaktifkan pengingat. */
    public function test_tc_pgt_03_pengguna_mengaktifkan_dan_menonaktifkan_pengingat(): void
    {
        ['pengguna' => $pengguna, 'jadwal' => $jadwal, 'pengingat' => $pengingat] = $this->buatPengingat();

        $this->browse(function (Browser $browser) use ($pengguna, $jadwal) {
            $browser->loginAs($pengguna)
                ->visit('/jadwal-pengangkutan')
                ->click('.reminder a.primary')
                ->waitForLocation('/pengingat')
                ->assertSee('Pengingat Jadwal')
                ->assertSee('Plastik')
                ->assertChecked('input[type="checkbox"][name="aktif"]')
                ->type('#waktu-'.$jadwal->id_jadwal, '06:15')
                ->press('Simpan pengaturan')
                ->waitForText('Pengaturan pengingat berhasil disimpan.')
                ->assertChecked('input[type="checkbox"][name="aktif"]');

            $browser->uncheck('input[type="checkbox"][name="aktif"]')
                ->press('Simpan pengaturan')
                ->waitForText('Pengaturan pengingat berhasil disimpan.')
                ->assertNotChecked('input[type="checkbox"][name="aktif"]');
        });

        $this->assertDatabaseHas('pengingat_jadwal', [
            'id_pengingat' => $pengingat->id_pengingat,
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'waktu_pengingat' => '06:15:00',
            'aktif' => false,
        ]);
        $this->assertDatabaseCount('pengingat_jadwal', 1);
    }

    /** TC-PGT-04 · Pengingat nonaktif tidak mengirim notifikasi. */
    public function test_tc_pgt_04_pengingat_nonaktif_tidak_dikirim(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna] = $this->buatPengingat(aktif: false);
        Notification::fake();

        Artisan::call('pengingat-jadwal:kirim');

        Notification::assertNotSentTo($pengguna, PengingatJadwalNotification::class);
        Notification::assertNothingSent();

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/jadwal-pengangkutan')
                ->click('.reminder a.primary')
                ->waitForLocation('/pengingat')
                ->assertNotChecked('input[type="checkbox"][name="aktif"]');
        });
    }

    /** TC-PGT-05 · Kegagalan kirim dicatat dan jadwal tetap dapat dilihat. */
    public function test_tc_pgt_05_gagal_kirim_dicatat_dan_jadwal_tetap_tampil(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna, 'jadwal' => $jadwal, 'pengingat' => $pengingat] = $this->buatPengingat();
        Log::spy();
        $this->mock(Dispatcher::class, function ($mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP mati'));
        });

        Artisan::call('pengingat-jadwal:kirim');

        Log::shouldHaveReceived('error')->once()->with(
            'Pengiriman pengingat jadwal gagal.',
            \Mockery::on(fn (array $context): bool => $context['id_pengingat'] === $pengingat->id_pengingat
                && $context['id_pengguna'] === $pengguna->id_pengguna
                && $context['id_jadwal'] === $jadwal->id_jadwal
                && $context['exception'] === 'SMTP mati'),
        );
        $this->assertDatabaseHas('pengingat_jadwal', [
            'id_pengingat' => $pengingat->id_pengingat,
            'aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($pengguna, $jadwal) {
            $browser->loginAs($pengguna)
                ->visit('/jadwal-pengangkutan?tanggal='.self::TANGGAL.'&lokasi='.$jadwal->locations()->value('lokasi_tempat_sampah.id_lokasi'))
                ->assertSee('Plastik')
                ->assertSee('Kantin TULT - A2')
                ->assertSee(substr($jadwal->jam_angkut, 0, 5));
        });
    }

    /** Jadwal yang tidak menerima pengingat tidak ditawarkan pada halaman pengaturan. */
    public function test_jadwal_tanpa_pengingat_menampilkan_keadaan_kosong(): void
    {
        ['pengguna' => $pengguna] = $this->buatPengingat(kirimPengingat: false);

        $this->browse(function (Browser $browser) use ($pengguna) {
            $browser->loginAs($pengguna)
                ->visit('/jadwal-pengangkutan')
                ->click('.reminder a.primary')
                ->waitForLocation('/pengingat')
                ->assertSee('Belum ada jadwal pengangkutan aktif.')
                ->assertMissing('input[name="id_jadwal"]');
        });
    }

    private function aturWaktuPengingat(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::TANGGAL.' 06:30:00', 'Asia/Jakarta'));
    }

    /**
     * @return array{pengguna: Pengguna, jadwal: Schedule, pengingat: PengingatJadwal}
     */
    private function buatPengingat(bool $aktif = true, bool $kirimPengingat = true): array
    {
        $kategori = KategoriSampah::create([
            'nama_kategori' => 'Plastik',
            'kode' => 'PLS',
            'status' => 'aktif',
        ]);
        $lokasi = LokasiTempatSampah::factory()->create([
            'nama_lokasi' => 'Kantin TULT - A2',
            'kode_titik' => 'A2',
            'kode_perangkat' => 'PRK-A2',
        ]);
        $jadwal = Schedule::create([
            'id_kategori' => $kategori->id_kategori,
            'pola' => 'mingguan',
            'hari' => 'senin',
            'berlaku_mulai' => '2026-11-01',
            'jam_buang_mulai' => '05:00:00',
            'jam_buang_selesai' => '06:30:00',
            'jam_angkut' => '07:00:00',
            'kirim_pengingat' => $kirimPengingat,
            'semua_area' => false,
            'status' => 'aktif',
        ]);
        $jadwal->locations()->attach($lokasi->id_lokasi);
        $pengguna = $this->pengguna();
        $pengingat = PengingatJadwal::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'waktu_pengingat' => '06:30:00',
            'aktif' => $aktif,
        ]);

        return compact('pengguna', 'jadwal', 'pengingat');
    }
}
