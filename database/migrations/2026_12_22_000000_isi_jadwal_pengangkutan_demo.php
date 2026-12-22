<?php

use Database\Seeders\JadwalDemoSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Mengisi contoh jadwal pengangkutan (mingguan dan sekali) supaya setiap anggota tim
 * langsung punya data demo cukup dengan `php artisan migrate`.
 * Dilewati di environment testing (php artisan test dan Dusk) agar test tetap mulai dari database kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        (new JadwalDemoSeeder)->run();
    }

    public function down(): void
    {
        // Data contoh dibiarkan; hapus lewat halaman Kelola Jadwal bila tidak diperlukan.
    }
};
