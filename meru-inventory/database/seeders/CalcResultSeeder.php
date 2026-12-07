<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\CalcService;
use Illuminate\Database\Seeder;

class CalcResultSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::getValue('rop_versi') === null) {
            Setting::setValue('rop_versi', 'A');
        }

        CalcService::recalculate('2026-10');
    }
}
