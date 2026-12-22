<?php

namespace Database\Seeders;

use App\Models\KategoriSampah;
use App\Models\LokasiTempatSampah;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * PBI-7/8/9 · Data contoh jadwal pengangkutan untuk demo: jadwal mingguan (setiap hari ada pengangkutan)
 * dan jadwal sekali (angkut khusus). Titik lokasi memakai data TitikLokasiSeeder (A1, A2, B1, C3, D1).
 * Aman dijalankan ulang: jadwal dikenali dari catatannya, jadi tidak dobel.
 */
class JadwalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = collect([
            ['Organik', 'ORG', '#4d9c1f'],
            ['Plastik', 'PLS', '#0b7dc4'],
            ['Kertas', 'KRT', '#c98a0b'],
        ])->mapWithKeys(fn (array $k) => [$k[0] => KategoriSampah::firstOrCreate(
            ['nama_kategori' => $k[0]],
            ['kode' => $k[1], 'warna_label' => $k[2], 'status' => 'aktif'],
        )->id_kategori]);

        if (LokasiTempatSampah::whereIn('kode_titik', ['A1', 'A2', 'B1', 'C3', 'D1'])->count() < 5) {
            $this->call(TitikLokasiSeeder::class);
        }
        $lokasi = LokasiTempatSampah::whereIn('kode_titik', ['A1', 'A2', 'B1', 'C3', 'D1'])
            ->pluck('id_lokasi', 'kode_titik');

        $hariIni = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $awalMinggu = $hariIni->startOfWeek(CarbonImmutable::MONDAY);

        // [catatan, kategori, hari, buang mulai, buang selesai, angkut, titik ([] = semua area)]
        $mingguan = [
            ['Organik Senin: sisa makanan kantin dan asrama', 'Organik', 'senin', '07:00', '10:00', '10:30', ['A1', 'C3']],
            ['Plastik Selasa: botol dan gelas plastik', 'Plastik', 'selasa', '08:00', '14:00', '15:00', ['A1', 'A2', 'D1']],
            ['Kertas Rabu: kardus dan kertas bekas', 'Kertas', 'rabu', '08:00', '13:00', '14:00', ['A2', 'B1', 'D1']],
            ['Organik Kamis: sisa makanan kantin dan asrama', 'Organik', 'kamis', '07:00', '10:00', '10:30', ['A1', 'C3']],
            ['Plastik Jumat: botol dan gelas plastik', 'Plastik', 'jumat', '08:00', '11:00', '13:00', ['A1', 'A2', 'D1']],
            ['Kertas Sabtu: angkut kertas seluruh area kampus', 'Kertas', 'sabtu', '08:00', '11:00', '12:00', []],
            ['Organik Minggu: sisa makanan asrama', 'Organik', 'minggu', '07:00', '09:00', '09:30', ['C3']],
        ];

        foreach ($mingguan as [$catatan, $nama, $hari, $mulai, $selesai, $angkut, $titik]) {
            $this->simpan($catatan, [
                'id_kategori' => $kategori[$nama],
                'pola' => 'mingguan',
                'hari' => $hari,
                'berlaku_mulai' => $awalMinggu->toDateString(),
                'berlaku_sampai' => null,
                'jam_buang_mulai' => $mulai,
                'jam_buang_selesai' => $selesai,
                'jam_angkut' => $angkut,
            ], $titik, $lokasi);
        }

        // [catatan, kategori, tanggal, buang mulai, buang selesai, angkut, titik ([] = semua area)]
        $sekali = [
            ['Angkut khusus: plastik sisa acara di Pendopo', 'Plastik', $hariIni, '13:00', '16:00', '16:30', ['D1']],
            ['Angkut khusus: kardus pindahan lab Gedung Selaru', 'Kertas', $hariIni->addDays(3), '09:00', '12:00', '13:00', ['B1']],
            ['Kerja bakti kampus: angkut organik seluruh area', 'Organik', $hariIni->addDays(7), '06:30', '09:00', '10:00', []],
        ];

        foreach ($sekali as [$catatan, $nama, $tanggal, $mulai, $selesai, $angkut, $titik]) {
            $this->simpan($catatan, [
                'id_kategori' => $kategori[$nama],
                'pola' => 'sekali',
                'hari' => null,
                'berlaku_mulai' => $tanggal->toDateString(),
                'berlaku_sampai' => $tanggal->toDateString(),
                'jam_buang_mulai' => $mulai,
                'jam_buang_selesai' => $selesai,
                'jam_angkut' => $angkut,
            ], $titik, $lokasi);
        }
    }

    /**
     * @param  array<int, string>  $titik  kode titik; kosong berarti berlaku di semua area
     * @param  \Illuminate\Support\Collection<string, int>  $lokasi
     */
    private function simpan(string $catatan, array $data, array $titik, $lokasi): void
    {
        $jadwal = Schedule::updateOrCreate(['catatan' => $catatan], $data + [
            'interval_hari' => null,
            'hari_ke' => null,
            'kirim_pengingat' => true,
            'semua_area' => $titik === [],
            'status' => 'aktif',
        ]);

        $jadwal->locations()->sync(
            collect($titik)->map(fn (string $kode) => $lokasi[$kode] ?? null)->filter()->values()->all()
        );
    }
}
