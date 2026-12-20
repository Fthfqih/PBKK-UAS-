<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AssistantSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.seed_passwords.assistant');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set SEED_ASSISTANT_PASSWORD in the local environment before seeding.');
        }

        User::updateOrCreate(
            ['email' => 'assistant@siasprak.test'],
            [
                'name' => 'Asisten Praktikum',
                'role' => 'assistant',
                'approval_status' => 'approved',
                'password' => Hash::make($password),
            ],
        );
    }
}
