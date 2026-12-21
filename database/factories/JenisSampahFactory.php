<?php

namespace Database\Factories;

use App\Models\JenisSampah;
use App\Models\KategoriSampah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JenisSampah>
 */
class JenisSampahFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_kategori' => KategoriSampah::factory(),
            'nama_jenis' => fake()->unique()->words(2, true),
            'diterima' => true,
        ];
    }
}
