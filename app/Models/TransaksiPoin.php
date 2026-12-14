<?php

namespace App\Models;

use Database\Factories\TransaksiPoinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaksi reward point (PBI-13 mencatat, PBI-2/17/18 menampilkan).
 * jenis "Perolehan" menambah saldo; jenis lain (Penukaran, Pengurangan, Koreksi) mengurangi saldo.
 * Transaksi keluar boleh tersimpan positif maupun negatif: saldo selalu memakai nilai mutlaknya.
 */
class TransaksiPoin extends Model
{
    use HasFactory;

    public const PEROLEHAN = 'Perolehan';

    /** Ekspresi SQL saldo, dipakai bersama halaman Profil (PBI-2), Saldo (PBI-17), dan Riwayat Poin (PBI-18). */
    public const SQL_SALDO = "COALESCE(SUM(CASE WHEN jenis = 'Perolehan' THEN jumlah_poin ELSE -ABS(jumlah_poin) END), 0)";

    /** Saldo poin seorang pengguna. */
    public static function saldo(int|string $idPengguna): int
    {
        return (int) static::query()->where('id_pengguna', $idPengguna)->selectRaw(self::SQL_SALDO.' AS saldo')->value('saldo');
    }

    protected $table = 'transaksi_poin';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = ['id_pengguna', 'id_aktivitas', 'id_aturan', 'tanggal', 'jenis', 'jumlah_poin', 'keterangan'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function aturan(): BelongsTo
    {
        return $this->belongsTo(AturanReward::class, 'id_aturan', 'id_aturan');
    }

    public function aktivitas(): BelongsTo
    {
        return $this->belongsTo(AktivitasPemilahan::class, 'id_aktivitas', 'id_aktivitas');
    }

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    protected static function newFactory(): TransaksiPoinFactory
    {
        return TransaksiPoinFactory::new();
    }
}
