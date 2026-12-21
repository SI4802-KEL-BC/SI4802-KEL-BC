<?php

namespace Database\Seeders;

use App\Models\KategoriSampah;
use Illuminate\Database\Seeder;

/**
 * Isi awal deskripsi, karakteristik, dan cara penanganan untuk kategori bawaan,
 * supaya halaman Detail Kategori (PBI-6) dan Panduan tidak kosong.
 * Hanya mengisi kolom yang masih kosong: isian Admin di Kelola Kategori tidak ditimpa.
 */
class KategoriKontenSeeder extends Seeder
{
    /** @var array<string, array{deskripsi: string, karakteristik: string, cara_penanganan: string}> */
    public const DATA = [
        'Organik' => [
            'deskripsi' => 'Sampah yang berasal dari makhluk hidup dan dapat terurai secara alami, misalnya sisa makanan dan dedaunan.',
            'karakteristik' => 'Mudah membusuk, Berbau bila dibiarkan lama, Mengandung air, Dapat dijadikan kompos',
            'cara_penanganan' => "1. Pisahkan sisa makanan dari plastik dan kertas.\n2. Tiriskan kuah atau cairan sebelum dibuang.\n3. Buang ke tong sampah organik (hijau).\n4. Jangan campur dengan sampah anorganik agar bisa diolah menjadi kompos.",
        ],
        'Plastik' => [
            'deskripsi' => 'Sampah berbahan plastik seperti botol, gelas, dan kemasan yang dapat didaur ulang bila bersih.',
            'karakteristik' => 'Ringan, Tidak mudah terurai, Bisa didaur ulang bila bersih, Sering berupa kemasan sekali pakai',
            'cara_penanganan' => "1. Kosongkan sisa minuman atau makanan.\n2. Bilas singkat lalu keringkan.\n3. Lepas label dan tutup bila memungkinkan.\n4. Remas atau pipihkan botol agar hemat tempat, lalu buang ke tong plastik.",
        ],
        'Kertas' => [
            'deskripsi' => 'Sampah berbahan kertas dan karton yang dapat didaur ulang selama kering dan tidak berminyak.',
            'karakteristik' => 'Mudah menyerap air, Mudah sobek, Dapat didaur ulang bila kering, Tidak boleh berminyak',
            'cara_penanganan' => "1. Pastikan kertas kering dan tidak terkena minyak.\n2. Lipat atau pipihkan kardus.\n3. Pisahkan dari plastik pelapis atau staples bila bisa.\n4. Buang ke tong kertas.",
        ],
        'Logam' => [
            'deskripsi' => 'Sampah berbahan logam seperti kaleng dan aluminium yang bernilai tinggi untuk didaur ulang.',
            'karakteristik' => 'Keras, Tidak mudah terurai, Bisa berkarat, Bernilai daur ulang tinggi',
            'cara_penanganan' => "1. Kosongkan dan bilas kaleng.\n2. Hati-hati dengan tepi yang tajam.\n3. Pipihkan kaleng bila memungkinkan.\n4. Buang ke tong logam.",
        ],
        'Kaca' => [
            'deskripsi' => 'Sampah berbahan kaca seperti botol dan toples yang dapat didaur ulang, namun perlu ditangani hati-hati.',
            'karakteristik' => 'Keras namun mudah pecah, Tidak terurai secara alami, Dapat didaur ulang berkali-kali, Pecahannya tajam',
            'cara_penanganan' => "1. Kosongkan dan bilas botol atau toples.\n2. Lepas tutup logam atau plastik.\n3. Bungkus pecahan kaca dengan kertas tebal dan beri tanda \"KACA PECAH\".\n4. Letakkan perlahan di tong kaca, jangan dilempar.",
        ],
    ];

    public function run(): void
    {
        foreach (self::DATA as $namaKategori => $isi) {
            $kategori = KategoriSampah::query()
                ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($namaKategori)])
                ->first();

            if (! $kategori) {
                continue;
            }

            foreach ($isi as $kolom => $nilai) {
                if (blank($kategori->{$kolom})) {
                    $kategori->{$kolom} = $nilai;
                }
            }

            $kategori->save();
        }
    }
}
