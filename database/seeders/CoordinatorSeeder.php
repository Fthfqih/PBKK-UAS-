<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CoordinatorSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.seed_passwords.coordinator');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set SEED_COORDINATOR_PASSWORD in the local environment before seeding.');
        }

        User::updateOrCreate(
            ['email' => 'koordinator@siasprak.test'],
            [
                'name' => 'Koordinator Lab',
                'role' => 'coordinator',
                'approval_status' => 'approved',
                'password' => Hash::make($password),
            ],
        );
    }
}
