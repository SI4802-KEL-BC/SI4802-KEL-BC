<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\PengingatJadwal;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * PBI-9 · Contoh pengingat jadwal untuk akun demo (user@pilahku.test): pengingat 1 jam sebelum
 * jam angkut pada jadwal mingguan aktif. Pengingat yang sudah diatur pengguna tidak diubah.
 */
class PengingatDemoSeeder extends Seeder
{
    public function run(): void
    {
        $pengguna = Pengguna::where('email_kampus', 'user@pilahku.test')->first();
        if (! $pengguna) {
            return;
        }

        Schedule::query()
            ->where('status', 'aktif')
            ->where('kirim_pengingat', true)
            ->where('pola', 'mingguan')
            ->orderBy('id_jadwal')
            ->limit(4)
            ->get()
            ->each(function (Schedule $jadwal, int $urutan) use ($pengguna): void {
                $waktu = CarbonImmutable::createFromFormat('H:i:s', $jadwal->jam_angkut)->subHour()->format('H:i:s');

                PengingatJadwal::firstOrCreate(
                    ['id_pengguna' => $pengguna->id_pengguna, 'id_jadwal' => $jadwal->id_jadwal],
                    // Satu contoh dibuat nonaktif supaya status aktif/nonaktif terlihat saat demo.
                    ['waktu_pengingat' => $waktu, 'aktif' => $urutan !== 3],
                );
            });
    }
}
