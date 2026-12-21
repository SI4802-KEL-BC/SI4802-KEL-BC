<?php

namespace Database\Seeders;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use Illuminate\Database\Seeder;

/**
 * Data awal jenis sampah untuk pencarian Panduan (PBI-3) dan kolom "Jenis Sampah" di Kelola Kategori.
 * Jenis ditautkan ke kategori yang sudah ada berdasarkan nama kategori; kategori yang belum ada dilewati.
 * Aman dijalankan berulang: data yang sudah ada tidak diduplikasi.
 */
class JenisSampahSeeder extends Seeder
{
    /** @var array<string, list<string>> nama kategori => daftar jenis sampah */
    public const DATA = [
        'Organik' => [
            'Kulit Pisang', 'Kulit Jeruk', 'Sisa Nasi', 'Sisa Sayuran', 'Sisa Buah', 'Daun Kering',
            'Ampas Kopi', 'Ampas Teh', 'Cangkang Telur', 'Tulang Ikan', 'Ranting Kecil', 'Potongan Rumput',
        ],
        'Plastik' => [
            'Botol Plastik Air Mineral', 'Gelas Plastik', 'Sedotan Plastik', 'Kantong Plastik', 'Bungkus Makanan Ringan',
            'Tutup Botol Plastik', 'Wadah Makanan Plastik', 'Sendok Plastik', 'Botol Sampo', 'Plastik Kemasan Mi Instan',
        ],
        'Kertas' => [
            'Kertas HVS Bekas', 'Koran Bekas', 'Kardus', 'Buku Tulis Bekas', 'Majalah Bekas', 'Amplop',
            'Kotak Nasi Kertas', 'Gelas Kertas', 'Kemasan Susu Karton', 'Tisu Bekas Kering',
        ],
        'Logam' => [
            'Kaleng Minuman', 'Kaleng Makanan', 'Tutup Botol Logam', 'Aluminium Foil', 'Paku Bekas',
            'Kawat Bekas', 'Sendok Logam Rusak',
        ],
        'Kaca' => [
            'Botol Kaca', 'Toples Kaca', 'Gelas Kaca Pecah', 'Botol Kecap Kaca', 'Pecahan Cermin', 'Botol Parfum Kaca',
        ],
    ];

    public function run(): void
    {
        foreach (self::DATA as $namaKategori => $daftarJenis) {
            $kategori = KategoriSampah::query()
                ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($namaKategori)])
                ->first();

            if (! $kategori) {
                continue;
            }

            foreach ($daftarJenis as $namaJenis) {
                JenisSampah::firstOrCreate(
                    ['id_kategori' => $kategori->id_kategori, 'nama_jenis' => $namaJenis],
                    ['diterima' => true],
                );
            }
        }
    }
}
