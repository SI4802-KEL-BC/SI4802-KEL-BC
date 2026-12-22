<?php

use Database\Seeders\PanduanPemilahanSeeder;
use Database\Seeders\PengingatDemoSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Mengisi tabel yang masih kosong di database lokal tim: panduan_pemilahan (dari kategori aktif)
 * dan contoh pengingat_jadwal untuk akun demo. Dilewati di environment testing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        (new PanduanPemilahanSeeder)->run();
        (new PengingatDemoSeeder)->run();
    }

    public function down(): void
    {
        // Data contoh dibiarkan agar perubahan pengguna tidak hilang.
    }
};
