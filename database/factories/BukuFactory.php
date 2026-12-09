<?php

namespace Database\Factories;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

class BukuFactory extends Factory
{
    public function definition(): array
    {
        return [
            'isbn' => fake()->unique()->isbn13(),
            'judul' => fake()->sentence(3),
            'penulis' => fake()->name(),
            'id_kategori' => Kategori::inRandomOrder()->value('id_kategori') ?? Kategori::factory(),
            'harga' => fake()->numberBetween(2, 20) * 10000,
            'stok' => fake()->numberBetween(5, 50),
        ];
    }
}
