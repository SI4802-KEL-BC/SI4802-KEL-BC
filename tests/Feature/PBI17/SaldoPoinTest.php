<?php

namespace Tests\Feature\PBI17;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use App\Models\VerifikasiSampah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SaldoPoinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tc_17_01_pengguna_membuka_halaman_saldo_reward_point(): void
    {
        $pengguna = Pengguna::factory()->create();
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jumlah_poin' => 75,
        ]);

        $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('Poin Saya')
            ->assertSee('75 poin')
            ->assertSee('Ringkasan bulan berjalan')
            ->assertSee('Poin masuk per minggu')
            ->assertSee('Transaksi terbaru')
            ->assertSee('Cara mendapatkan poin');
    }

    public function test_tc_17_02_saldo_sama_dengan_jumlah_seluruh_31_transaksi(): void
    {
        $pengguna = Pengguna::factory()->create();

        foreach (range(1, 29) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'jumlah_poin' => 45,
                'keterangan' => 'Perolehan '.$nomor,
            ]);
        }

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jumlah_poin' => 30,
            'keterangan' => 'Perolehan tambahan',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Koreksi',
            'jumlah_poin' => -85,
            'keterangan' => 'Koreksi poin',
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('1.250 poin')
            ->assertSee('Dihitung dari 31 transaksi');

        $this->assertSame(31, $response->viewData('jumlahTransaksi'));
        $this->assertSame(1250, $response->viewData('saldoPoin'));
    }

    public function test_tc_17_03_ringkasan_bulan_ini_memuat_perolehan_koreksi_dan_aktivitas_terverifikasi(): void
    {
        $pengguna = Pengguna::factory()->create();
        $tanggalBulanIni = now()->startOfMonth()
            ->addDays(min(2, now()->day - 1))
            ->setTime(0, 1);

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => $tanggalBulanIni,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 95,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => $tanggalBulanIni->copy()->addHour(),
            'jenis' => 'Koreksi',
            'jumlah_poin' => -15,
        ]);
        AktivitasPemilahan::factory()->count(19)->terverifikasi()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal_waktu' => now(),
        ]);
        AktivitasPemilahan::factory()->count(3)->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal_waktu' => now(),
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('+95')
            ->assertSee('−15');

        $this->assertSame([
            'poinMasuk' => 95,
            'koreksi' => 15,
            'aktivitasTerverifikasi' => 19,
        ], $response->viewData('ringkasan'));
    }

    public function test_tc_17_04_grafik_merangkum_perolehan_delapan_minggu_dan_mengisi_minggu_kosong_dengan_nol(): void
    {
        $pengguna = Pengguna::factory()->create();
        $awalMinggu = now()->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        $poinPerMinggu = [10, 20, 0, 40, 0, 60, 0, 80];

        foreach ($poinPerMinggu as $offset => $jumlahPoin) {
            if ($jumlahPoin === 0) {
                continue;
            }

            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tanggal' => $awalMinggu->copy()->addWeeks($offset)->addDay()->setTime(0, 1),
                'jenis' => 'Perolehan',
                'jumlah_poin' => $jumlahPoin,
            ]);
        }

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => $awalMinggu->copy()->subDay(),
            'jenis' => 'Perolehan',
            'jumlah_poin' => 500,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => now(),
            'jenis' => 'Koreksi',
            'jumlah_poin' => -100,
        ]);

        $grafik = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('Delapan minggu terakhir')
            ->viewData('grafikMingguan');

        $this->assertSame($poinPerMinggu, $grafik->pluck('poin')->all());
    }

    public function test_tc_17_05_menampilkan_empat_transaksi_terbaru_dan_tautan_riwayat(): void
    {
        $pengguna = Pengguna::factory()->create();

        foreach (range(1, 20) as $nomor) {
            TransaksiPoin::factory()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'tanggal' => now()->subDays($nomor)->setTime(12, 0),
                'jumlah_poin' => $nomor,
                'keterangan' => 'Transaksi terbaru '.$nomor,
            ]);
        }

        $response = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('Lihat semua riwayat')
            ->assertSee('Riwayat Transaksi')
            ->assertSee('href="'.url('/transaksi').'"', false)
            ->assertSee('Transaksi terbaru 1')
            ->assertSee('Transaksi terbaru 2')
            ->assertSee('Transaksi terbaru 3')
            ->assertSee('Transaksi terbaru 4')
            ->assertDontSee('Transaksi terbaru 5');

        $this->assertSame(
            ['Transaksi terbaru 1', 'Transaksi terbaru 2', 'Transaksi terbaru 3', 'Transaksi terbaru 4'],
            $response->viewData('transaksiTerbaru')->pluck('keterangan')->all(),
        );
    }

    public function test_tc_17_06_saldo_bertambah_setelah_aktivitas_terverifikasi(): void
    {
        $pengguna = Pengguna::factory()->create();
        $admin = Pengguna::factory()->admin()->create();
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
        AturanReward::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'poin_per_satuan' => 5,
            'status' => 'aktif',
        ]);
        $aktivitas = AktivitasPemilahan::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'id_kategori' => $kategori->id_kategori,
            'jumlah' => 5,
        ]);
        VerifikasiSampah::factory()->ragu()->create(['id_aktivitas' => $aktivitas->id_aktivitas]);

        $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('0 poin');

        $this->actingAs($admin)->post(route('admin.verifikasi.proses', $aktivitas), [
            'keputusan' => 'setujui',
        ])->assertRedirect(route('admin.verifikasi.index'));

        $this->assertDatabaseHas('transaksi_poin', [
            'id_pengguna' => $pengguna->id_pengguna,
            'id_aktivitas' => $aktivitas->id_aktivitas,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 25,
        ]);
        $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('25 poin');
    }

    public function test_tc_17_07_panel_cara_mendapatkan_poin_hanya_memuat_aturan_aktif(): void
    {
        $pengguna = Pengguna::factory()->create();
        $kodeAktif = [];

        foreach (range(1, 5) as $nomor) {
            $kode = 'RWD-0'.$nomor;
            $kodeAktif[] = $kode;
            AturanReward::factory()->create([
                'kode_aturan' => $kode,
                'nama_aturan' => 'Aturan aktif '.$nomor,
                'status' => 'aktif',
                'berlaku_mulai' => today()->subDay(),
            ]);
        }

        AturanReward::factory()->create([
            'kode_aturan' => 'RWD-06',
            'nama_aturan' => 'Aturan nonaktif enam',
            'status' => 'nonaktif',
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.index'))
            ->assertOk()
            ->assertSee('Aturan aktif 1')
            ->assertSee('Aturan aktif 5')
            ->assertDontSee('Aturan nonaktif enam');

        $this->assertEqualsCanonicalizing($kodeAktif, $response->viewData('aturanAktif')->pluck('kode_aturan')->all());
    }
}
