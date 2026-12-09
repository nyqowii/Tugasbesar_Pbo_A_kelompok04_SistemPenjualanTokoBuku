<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Pelanggan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(KategoriSeeder::class);

        Buku::factory(20)->create();
        Pelanggan::factory(10)->create();
    }
}
