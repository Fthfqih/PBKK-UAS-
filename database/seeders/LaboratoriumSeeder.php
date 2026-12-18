<?php

namespace Database\Seeders;

use App\Models\Laboratorium;
use Illuminate\Database\Seeder;

class LaboratoriumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Lab Pemrograman',
            'Lab Citra',
            'Lab Sistem Cerdas',
            'Lab Multimedia',
        ] as $nama) {
            Laboratorium::query()->firstOrCreate(['nama' => $nama]);
        }
    }
}
