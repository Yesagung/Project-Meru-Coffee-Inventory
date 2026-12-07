<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MaterialSeeder::class,
            SpecialDaySeeder::class,
            DailyOctober2026Seeder::class,
            CalcResultSeeder::class,
        ]);
    }
}
