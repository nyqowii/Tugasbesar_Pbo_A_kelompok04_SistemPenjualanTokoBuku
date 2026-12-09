<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = ['Fiksi', 'Non-Fiksi', 'Sains', 'Teknologi', 'Komik', 'Pendidikan', 'Anak-anak'];

        foreach ($daftar as $nama) {
            Kategori::firstOrCreate(['nama_kategori' => $nama]);
        }
    }
}
