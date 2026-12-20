<?php

namespace Tests\Feature\PBI09;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use App\Models\Pengguna;
use App\Models\PengingatJadwal;
use App\Models\Schedule;
use App\Notifications\PengingatJadwalNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PengingatJadwalTest extends TestCase
{
    use RefreshDatabase;

    private const TANGGAL = '2026-11-16';

    private function aturWaktuPengingat(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::TANGGAL.' 06:30:00', 'Asia/Jakarta'));
    }

    /**
     * @return array{pengguna: Pengguna, jadwal: Schedule, pengingat: PengingatJadwal}
     */
    private function buatPengingat(bool $aktif = true, bool $kirimPengingat = true): array
    {
        $kategori = KategoriSampah::factory()->create([
            'nama_kategori' => 'Plastik',
            'kode' => 'PLS',
        ]);
        $lokasi = LokasiTempatSampah::factory()->create([
            'nama_lokasi' => 'Kantin TULT - A2',
            'kode_titik' => 'A2',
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

        $pengguna = Pengguna::factory()->create();
        $pengingat = PengingatJadwal::create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'waktu_pengingat' => '06:30:00',
            'aktif' => $aktif,
        ]);

        return compact('pengguna', 'jadwal', 'pengingat');
    }

    public function test_tombol_atur_pengingat_membuka_halaman_pengaturan(): void
    {
        $response = $this->get(route('schedules.public'))
            ->assertOk()
            ->assertSee('href="'.route('pengingat.index').'"', false)
            ->assertSee('>Atur Pengingat</a>', false);

        $this->assertSame(2, substr_count($response->getContent(), 'href="'.route('pengingat.index').'"'));
    }

    /** TC-PGT-01: Pengingat terkirim saat waktu pengingat tiba. */
    public function test_tc_pgt_01_mengirim_pengingat_saat_waktu_pengingat_tiba(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna, 'pengingat' => $pengingat] = $this->buatPengingat();
        Notification::fake();

        Artisan::call('pengingat-jadwal:kirim');

        Notification::assertSentToTimes($pengguna, PengingatJadwalNotification::class, 1);
        Notification::assertSentTo($pengguna, PengingatJadwalNotification::class,
            fn (PengingatJadwalNotification $notification, array $channels): bool => $notification->pengingat->is($pengingat)
                && $channels === ['mail']);

        $mail = (new PengingatJadwalNotification($pengingat->load(['jadwal.category', 'jadwal.locations'])))->toMail($pengguna);
        $isiEmail = $mail->render()->toHtml();
        $this->assertStringContainsString('Plastik', $isiEmail);
        $this->assertStringContainsString('Kantin TULT - A2', $isiEmail);
        $this->assertStringContainsString('07:00', $isiEmail);
    }

    /** TC-PGT-02: Pengguna membuka notifikasi dan melihat info jadwal. */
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

    /** TC-PGT-03: Pengguna dapat mengaktifkan dan menonaktifkan pengingat. */
    public function test_tc_pgt_03_pengguna_mengaktifkan_dan_menonaktifkan_pengingat(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna, 'jadwal' => $jadwal, 'pengingat' => $pengingat] = $this->buatPengingat();
        $pengingat->delete();
        $data = [
            'id_jadwal' => $jadwal->id_jadwal,
            'waktu_pengingat' => '06:30',
            'aktif' => '1',
        ];

        $this->actingAs($pengguna)
            ->get(route('pengingat.index'))
            ->assertOk()
            ->assertSee('Pengingat Jadwal')
            ->assertSee('type="checkbox" name="aktif" value="1" checked', false)
            ->assertSee('type="time" name="waktu_pengingat"', false);

        $this->actingAs($pengguna)
            ->followingRedirects()
            ->post(route('pengingat.simpan'), $data)
            ->assertOk()
            ->assertSee('Pengaturan pengingat berhasil disimpan.')
            ->assertSee('window.setTimeout', false)
            ->assertSee('3000', false);
        $this->assertDatabaseHas('pengingat_jadwal', [
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'aktif' => true,
        ]);

        $this->actingAs($pengguna)
            ->post(route('pengingat.simpan'), [...$data, 'aktif' => '0'])
            ->assertRedirect(route('pengingat.index'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengingat_jadwal', [
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'aktif' => false,
        ]);
        $this->assertDatabaseCount('pengingat_jadwal', 1);
    }

    /** TC-PGT-04: Pengingat yang nonaktif tidak dikirim. */
    public function test_tc_pgt_04_tidak_mengirim_pengingat_yang_nonaktif(): void
    {
        $this->aturWaktuPengingat();
        ['pengguna' => $pengguna] = $this->buatPengingat(aktif: false);
        Notification::fake();

        Artisan::call('pengingat-jadwal:kirim');

        Notification::assertNotSentTo($pengguna, PengingatJadwalNotification::class);
        Notification::assertNothingSent();
    }

    /** TC-PGT-05: Gagal mengirim dicatat dan jadwal tetap dapat dilihat. */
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

        $this->get(route('schedules.public', [
            'tanggal' => self::TANGGAL,
            'lokasi' => $jadwal->locations()->value('lokasi_tempat_sampah.id_lokasi'),
        ]))
            ->assertOk()
            ->assertSee('Plastik')
            ->assertSee('Kantin TULT - A2')
            ->assertSee('07:00');
    }

    public function test_pengguna_tidak_dapat_mengaktifkan_pengingat_untuk_jadwal_yang_tidak_menerimanya(): void
    {
        ['pengguna' => $pengguna, 'jadwal' => $jadwal] = $this->buatPengingat(aktif: false, kirimPengingat: false);

        $this->actingAs($pengguna)
            ->post(route('pengingat.simpan'), [
                'id_jadwal' => $jadwal->id_jadwal,
                'waktu_pengingat' => '06:30',
                'aktif' => '1',
            ])
            ->assertSessionHasErrors('id_jadwal');

        $this->assertDatabaseHas('pengingat_jadwal', [
            'id_pengguna' => $pengguna->id_pengguna,
            'id_jadwal' => $jadwal->id_jadwal,
            'aktif' => false,
        ]);
    }
}
