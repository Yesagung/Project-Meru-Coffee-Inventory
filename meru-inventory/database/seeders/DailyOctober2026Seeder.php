<?php

namespace Database\Seeders;

use App\Services\ImportService;
use Illuminate\Database\Seeder;

class DailyOctober2026Seeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seed-data/daily_october_2026.csv');
        ImportService::importDailyCsv($path, null, false);
    }
}
