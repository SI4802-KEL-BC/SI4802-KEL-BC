<?php

namespace Tests\Feature\PBI13;

use App\Models\AktivitasPemilahan;
use App\Models\AturanReward;
use App\Models\KategoriSampah;
use App\Models\SesiPembuangan;
use App\Models\TransaksiPoin;
use App\Services\PointService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-13 · Poin saat aktivitas Terverifikasi memakai aturan reward PBI-16 sesuai dokumen:
 * hanya aturan Aktif, jenis Penambahan, berlaku_mulai sudah tiba; dicatat "Perolehan" beserta id_aturan.
 */
class PointServiceTest extends TestCase
{
    use RefreshDatabase;

    private KategoriSampah $plastik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plastik = KategoriSampah::factory()->create(['nama_kategori' => 'Plastik']);
    }

    private function aturan(array $atribut = []): AturanReward
    {
        return AturanReward::factory()->create($atribut + [
            'id_kategori' => $this->plastik->id_kategori,
            'jenis_aturan' => 'Penambahan',
            'poin_per_satuan' => 10,
            'satuan' => 'per item',
            'batas_per_hari' => null,
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'status' => 'aktif',
        ]);
    }

    private function aktivitas(array $atribut = []): AktivitasPemilahan
    {
        return AktivitasPemilahan::factory()->terverifikasi(0)->create($atribut + ['id_kategori' => $this->plastik->id_kategori]);
    }

    private function poin(AktivitasPemilahan $aktivitas): int
    {
        return app(PointService::class)->berikanPoin($aktivitas);
    }

    public function test_poin_dicatat_sebagai_perolehan_beserta_id_aturan(): void
    {
        $aturan = $this->aturan();
        $aktivitas = $this->aktivitas();

        $this->assertSame(10, $this->poin($aktivitas));

        $transaksi = TransaksiPoin::sole();
        $this->assertSame('Perolehan', $transaksi->jenis);
        $this->assertSame($aturan->id_aturan, (int) $transaksi->id_aturan);
        $this->assertSame($aktivitas->id_aktivitas, (int) $transaksi->id_aktivitas);
        $this->assertSame(10, (int) $aktivitas->fresh()->poin_diperoleh);
    }

    public function test_aturan_yang_belum_berlaku_tidak_dipakai(): void
    {
        $this->aturan(['berlaku_mulai' => now()->addDays(3)->toDateString()]);

        $this->assertSame(0, $this->poin($this->aktivitas()));
        $this->assertSame(0, TransaksiPoin::count());
    }

    public function test_tc_16_12_aturan_nonaktif_tidak_dipakai_point_engine(): void
    {
        $this->aturan(['status' => 'nonaktif']);
        $this->aturan(['jenis_aturan' => 'Pengurangan', 'satuan' => 'flat']);

        $this->assertSame(0, $this->poin($this->aktivitas()));
        $this->assertSame(0, TransaksiPoin::count());
    }

    public function test_aturan_lintas_kategori_dipakai_bila_tidak_ada_aturan_khusus(): void
    {
        $global = $this->aturan(['id_kategori' => null, 'poin_per_satuan' => 3]);

        $this->assertSame(3, $this->poin($this->aktivitas()));
        $this->assertSame($global->id_aturan, (int) TransaksiPoin::sole()->id_aturan);
    }

    public function test_aturan_khusus_kategori_didahulukan_dari_lintas_kategori(): void
    {
        $this->aturan(['id_kategori' => null, 'poin_per_satuan' => 3]);
        $khusus = $this->aturan(['poin_per_satuan' => 7, 'satuan' => 'per kg']);

        $this->assertSame(7, $this->poin($this->aktivitas()));
        $this->assertSame($khusus->id_aturan, (int) TransaksiPoin::sole()->id_aturan);
    }

    public function test_satuan_per_item_dikali_jumlah_dan_flat_tidak(): void
    {
        $this->aturan(['poin_per_satuan' => 4]);
        $this->assertSame(12, $this->poin($this->aktivitas(['jumlah' => 3])));

        AturanReward::query()->update(['status' => 'nonaktif']);
        $this->aturan(['poin_per_satuan' => 5, 'satuan' => 'flat']);
        $this->assertSame(5, $this->poin($this->aktivitas(['jumlah' => 3])));
    }

    public function test_batas_per_hari_membatasi_poin_per_pengguna(): void
    {
        $this->aturan(['poin_per_satuan' => 10, 'batas_per_hari' => 25]);
        $pertama = $this->aktivitas();
        $pemilik = $pertama->id_pengguna;
        $lain = fn () => $this->aktivitas(['id_sesi' => SesiPembuangan::factory()->create(['id_pengguna' => $pemilik])->id_sesi]);

        $this->assertSame(10, $this->poin($pertama));
        $this->assertSame(10, $this->poin($lain()));
        $this->assertSame(5, $this->poin($lain()));  // sisa batas 25 - 20
        $this->assertSame(0, $this->poin($lain()));  // batas habis: tidak ada transaksi baru

        $this->assertSame(25, (int) TransaksiPoin::where('id_pengguna', $pemilik)->sum('jumlah_poin'));
        $this->assertSame(3, TransaksiPoin::count());

        // Pengguna lain punya batas sendiri.
        $this->assertSame(10, $this->poin($this->aktivitas()));
    }

    public function test_aktivitas_tanpa_kategori_tidak_mendapat_poin(): void
    {
        $this->aturan(['id_kategori' => null]);

        $this->assertSame(0, $this->poin($this->aktivitas(['id_kategori' => null])));
    }
}
