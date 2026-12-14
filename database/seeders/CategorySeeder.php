<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categories')->insertOrIgnore([
            ['slug' => 'akademik', 'name' => 'Akademik'],
            ['slug' => 'fasilitas', 'name' => 'Fasilitas'],
            ['slug' => 'hubungan-dosen-mahasiswa', 'name' => 'Hubungan dosen-mahasiswa'],
            ['slug' => 'kesejahteraan-diri', 'name' => 'Kesejahteraan diri'],
        ]);
    }
}
