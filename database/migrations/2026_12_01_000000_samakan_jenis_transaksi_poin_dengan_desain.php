<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Design tabel transaksi_poin: kolom jenis bernilai "Masuk" / "Keluar".
 * Versi awal PointService mencatat poin aktivitas sebagai "Perolehan"; baris lama itu disamakan menjadi "Masuk"
 * supaya saldo dan riwayat poin (PBI-17, PBI-18) ikut menghitungnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transaksi_poin')) {
            DB::table('transaksi_poin')->where('jenis', 'Perolehan')->update(['jenis' => 'Masuk']);
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: "Masuk" adalah nilai yang benar menurut design tabel.
    }
};
