<?php

use Database\Seeders\JenisSampahSeeder;
use Database\Seeders\KategoriKontenSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Migration data: setelah pull, cukup `php artisan migrate` lalu refresh, dan setiap laptop anggota tim
 * mendapat isi yang sama untuk kategori bawaan (deskripsi, karakteristik, cara penanganan) serta jenis sampah.
 *
 * Aman untuk data yang sudah ada: hanya mengisi kolom yang masih kosong dan menambah jenis sampah yang belum ada.
 * Kategori yang belum dibuat dilewati (tidak membuat kategori baru), jadi database test tidak terpengaruh.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new KategoriKontenSeeder)->run();
        (new JenisSampahSeeder)->run();
    }

    public function down(): void
    {
        // Data isian tidak dihapus saat rollback agar perubahan Admin tidak hilang.
    }
};
