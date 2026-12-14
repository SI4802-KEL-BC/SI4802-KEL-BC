<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan jenis transaksi poin aktivitas menjadi "Perolehan", nilai yang dibaca halaman Profil (PBI-2),
 * Saldo (PBI-17), dan Riwayat Poin (PBI-18). Baris "Masuk" berasal dari versi PointService sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transaksi_poin')) {
            DB::table('transaksi_poin')->where('jenis', 'Masuk')->update(['jenis' => 'Perolehan']);
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: "Perolehan" adalah nilai yang dipakai semua modul poin.
    }
};
