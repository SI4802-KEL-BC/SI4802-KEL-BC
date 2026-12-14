<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Dulu mengubah jenis "Perolehan" menjadi "Masuk". Dibatalkan karena PBI-2, PBI-17, dan PBI-18 membaca "Perolehan";
 * sekarang tidak melakukan apa-apa. Database yang sudah terlanjur menjalankannya diperbaiki oleh migration
 * 2026_12_14_000000_kembalikan_jenis_transaksi_poin_ke_perolehan.
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
