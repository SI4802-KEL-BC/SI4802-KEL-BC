<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingat_jadwal', function (Blueprint $table): void {
            $table->id('id_pengingat');
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->foreignId('id_jadwal')->constrained('jadwal_pengangkutan', 'id_jadwal')->cascadeOnDelete();
            $table->time('waktu_pengingat');
            $table->boolean('aktif')->default(true);
            $table->unique(['id_pengguna', 'id_jadwal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_jadwal');
    }
};
