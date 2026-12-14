<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ForbiddenWordSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('forbidden_words')->insertOrIgnore([
            ['word' => 'anjing', 'action' => 'tahan'],
            ['word' => 'bodoh', 'action' => 'sensor'],
            ['word' => 'goblok', 'action' => 'tahan'],
        ]);
    }
}
