<?php

namespace Tests\Feature\PBI18;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\Pengguna;
use App\Models\TransaksiPoin;
use App\Services\PointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPoinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_pengunjung_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get(route('poin.riwayat'))->assertRedirect(route('login'));
    }

    public function test_pengguna_hanya_melihat_transaksi_miliknya_sendiri(): void
    {
        $pengguna = Pengguna::factory()->create();
        $penggunaLain = Pengguna::factory()->create();

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'keterangan' => 'Poin aktivitas saya',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $penggunaLain->id_pengguna,
            'keterangan' => 'Transaksi rahasia pengguna lain',
        ]);

        $this->actingAs($pengguna)
            ->get(route('poin.riwayat'))
            ->assertOk()
            ->assertSee('Poin aktivitas saya')
            ->assertDontSee('Transaksi rahasia pengguna lain');
    }

    public function test_ringkasan_menghitung_poin_diperoleh_digunakan_dan_saldo(): void
    {
        $pengguna = Pengguna::factory()->create();

        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Perolehan',
            'jumlah_poin' => 100,
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'jenis' => 'Penukaran',
            'jumlah_poin' => 30,
        ]);
        TransaksiPoin::factory()->create([
            'jenis' => 'Perolehan',
            'jumlah_poin' => 500,
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.riwayat'));

        $response->assertOk();
        $this->assertSame([
            'saldo' => 70,
            'diperoleh' => 100,
            'digunakan' => 30,
        ], $response->viewData('ringkasan'));
    }

    public function test_riwayat_menampilkan_aturan_pbi_16_yang_menghasilkan_perolehan(): void
    {
        $kategori = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
        $aturan = AturanReward::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'kode_aturan' => 'RWD-01',
            'nama_aturan' => 'Poin Plastik per Item',
            'jenis_aturan' => 'Penambahan',
            'poin_per_satuan' => 5,
            'satuan' => 'per item',
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'status' => 'aktif',
        ]);
        $aktivitas = AktivitasPemilahan::factory()->terverifikasi(0)->create([
            'id_kategori' => $kategori->id_kategori,
            'jumlah' => 3,
        ]);

        $this->assertSame(15, app(PointService::class)->berikanPoin($aktivitas));
        $this->assertSame($aturan->id_aturan, (int) TransaksiPoin::sole()->id_aturan);

        $this->actingAs($aktivitas->pengguna)
            ->get(route('poin.riwayat'))
            ->assertOk()
            ->assertSee('Poin Plastik per Item')
            ->assertSee('Poin aktivitas pemilahan');
    }

    public function test_filter_tanggal_dan_jenis_menghasilkan_transaksi_yang_cocok(): void
    {
        $pengguna = Pengguna::factory()->create();
        $cocok = TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-15 12:00:00',
            'jenis' => 'Perolehan',
            'keterangan' => 'Transaksi Oktober',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-09-30 23:59:59',
            'jenis' => 'Perolehan',
            'keterangan' => 'Transaksi September',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-20 12:00:00',
            'jenis' => 'Penukaran',
            'keterangan' => 'Penukaran Oktober',
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.riwayat', [
            'dari' => '2026-10-01',
            'sampai' => '2026-10-31',
            'jenis' => 'Perolehan',
        ]));

        $response->assertOk()
            ->assertSee('Transaksi Oktober')
            ->assertDontSee('Transaksi September')
            ->assertDontSee('Penukaran Oktober');
        $this->assertSame([$cocok->id_transaksi], $response->viewData('transaksi')->pluck('id_transaksi')->all());
    }

    public function test_filter_tanggal_menerima_batas_awal_dan_akhir_secara_inklusif(): void
    {
        $pengguna = Pengguna::factory()->create();
        $awal = TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-01 00:00:00',
        ]);
        $akhir = TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-31 23:59:59',
        ]);
        TransaksiPoin::factory()->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-11-01 00:00:00',
        ]);

        $transaksi = $this->actingAs($pengguna)
            ->get(route('poin.riwayat', ['dari' => '2026-10-01', 'sampai' => '2026-10-31']))
            ->assertOk()
            ->viewData('transaksi');

        $this->assertEqualsCanonicalizing(
            [$awal->id_transaksi, $akhir->id_transaksi],
            $transaksi->pluck('id_transaksi')->all(),
        );
    }

    public function test_filter_tanggal_dan_jenis_dibawa_ke_tautan_pagination(): void
    {
        $pengguna = Pengguna::factory()->create();

        TransaksiPoin::factory()->count(11)->create([
            'id_pengguna' => $pengguna->id_pengguna,
            'tanggal' => '2026-10-15 12:00:00',
            'jenis' => 'Perolehan',
        ]);

        $response = $this->actingAs($pengguna)->get(route('poin.riwayat', [
            'dari' => '2026-10-01',
            'sampai' => '2026-10-31',
            'jenis' => 'Perolehan',
        ]));
        $transaksi = $response->assertOk()->viewData('transaksi');

        $this->assertSame(11, $transaksi->total());
        $this->assertCount(10, $transaksi);
        $this->assertStringContainsString('dari=2026-10-01', $transaksi->nextPageUrl());
        $this->assertStringContainsString('sampai=2026-10-31', $transaksi->nextPageUrl());
        $this->assertStringContainsString('jenis=Perolehan', $transaksi->nextPageUrl());
        $this->assertStringContainsString('page=2', $transaksi->nextPageUrl());
    }

    public function test_transaksi_tanpa_hasil_menampilkan_pesan_kosong(): void
    {
        $this->actingAs(Pengguna::factory()->create())
            ->get(route('poin.riwayat'))
            ->assertOk()
            ->assertSee('Belum ada transaksi poin')
            ->assertSee('Transaksi poin dari aktivitas dan penukaran akan muncul di sini.');
    }

    public function test_rentang_tanggal_tidak_valid_ditolak(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->from(route('poin.riwayat'))
            ->get(route('poin.riwayat', ['dari' => '2026-10-31', 'sampai' => '2026-10-01']))
            ->assertRedirect(route('poin.riwayat'))
            ->assertSessionHasErrors('sampai');
    }
}
