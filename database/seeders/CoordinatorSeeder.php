<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoordinatorSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'koordinator@siasprak.test'],
            [
                'name' => 'Koordinator Lab',
                'role' => 'coordinator',
                'password' => Hash::make('SiAsprak@123'),
            ],
        );
    }
}
