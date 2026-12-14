<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data wajib (aman di semua environment)
        $this->call([
            CategorySeeder::class,
            ForbiddenWordSeeder::class,
        ]);

        // Akun demo hanya untuk lokal/testing
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        User::updateOrCreate(['email' => 'admin@sandika.test'], [
            'nomor_induk' => 'admin',
            'password' => env('SANDIKA_ADMIN_PASSWORD', 'admin12345'),
            'peran' => 'admin',
        ]);

        User::updateOrCreate(['email' => 'rina@mhs.kampus.ac.id'], [
            'nomor_induk' => '30602300127',
            'password' => 'password123',
            'peran' => 'mahasiswa',
        ]);

        User::updateOrCreate(['email' => 'budi@kampus.ac.id'], [
            'nomor_induk' => '0612038401',
            'password' => 'password123',
            'peran' => 'dosen',
        ]);
    }
}
