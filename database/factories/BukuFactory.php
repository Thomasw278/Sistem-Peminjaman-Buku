<?php

namespace Database\Factories;

use App\Models\Buku;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Buku>
 */
class BukuFactory extends Factory
{
    protected $model = Buku::class;

    public function definition(): array
    {
        return [
            'kategori' => fake()->randomElement(array_keys(Buku::KATEGORI)),
            'judul' => rtrim(fake()->sentence(3), '.'),
            'penulis' => fake()->name(),
            'penerbit' => fake()->company(),
            'tahun_terbit' => fake()->numberBetween(1990, 2025),
            'stok' => 3,
            'harga_buku' => 85000,
            'deskripsi' => fake()->paragraph(),
        ];
    }
}
