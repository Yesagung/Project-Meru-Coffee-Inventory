<?php

namespace Database\Seeders;

use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpecialDaySeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('username', 'owner')->first();

        SpecialDay::query()->updateOrCreate(
            ['tanggal' => '2026-10-25'],
            [
                'keterangan' => 'Hari event',
                'user_id' => $owner?->id,
            ]
        );
    }
}
