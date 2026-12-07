<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $ownerPassword = (string) config('meru.seed_owner_password');
        $stafPassword = (string) config('meru.seed_staf_password');

        $users = [
            [
                'username' => 'owner',
                'name' => 'Owner',
                'password' => $ownerPassword,
                'role' => 'owner',
                'pic_kategori' => null,
                'is_active' => true,
            ],
            [
                'username' => 'barista1',
                'name' => 'Barista 1',
                'password' => $stafPassword,
                'role' => 'staf',
                'pic_kategori' => 'minuman',
                'is_active' => true,
            ],
            [
                'username' => 'chef1',
                'name' => 'Chef 1',
                'password' => $stafPassword,
                'role' => 'staf',
                'pic_kategori' => 'makanan',
                'is_active' => true,
            ],
            [
                'username' => 'chef2',
                'name' => 'Chef 2',
                'password' => $stafPassword,
                'role' => 'staf',
                'pic_kategori' => 'makanan',
                'is_active' => true,
            ],
        ];

        foreach ($users as $data) {
            User::query()->updateOrCreate(
                ['username' => $data['username']],
                $data
            );
        }
    }
}
