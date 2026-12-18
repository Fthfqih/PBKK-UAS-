<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AssistantSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'assistant@siasprak.test'],
            [
                'name' => 'Asisten Praktikum',
                'role' => 'assistant',
                'password' => Hash::make('Asisten@123'),
            ],
        );
    }
}
