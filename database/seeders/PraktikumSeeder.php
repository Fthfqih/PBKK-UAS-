<?php

namespace Database\Seeders;

use App\Models\Praktikum;
use App\Models\User;
use Illuminate\Database\Seeder;

class PraktikumSeeder extends Seeder
{
    public function run(): void
    {
        $coordinator = User::query()
            ->where('role', 'coordinator')
            ->orderBy('id')
            ->first();

        if ($coordinator === null) {
            throw new RuntimeException('PraktikumSeeder membutuhkan minimal satu pengguna dengan role coordinator.');
        }

        foreach ([
            ['kode_mk' => 'Kompro', 'nama_praktikum' => 'Proyek Komputer & Pemrograman', 'semester' => 1],
            ['kode_mk' => 'PSM', 'nama_praktikum' => 'Proyek Sistem Multimedia', 'semester' => 1],
            ['kode_mk' => 'BASDA', 'nama_praktikum' => 'Proyek Basis Data', 'semester' => 3],
            ['kode_mk' => 'ALIN', 'nama_praktikum' => 'Proyek Aljabar Linear', 'semester' => 3],
            ['kode_mk' => 'RPL', 'nama_praktikum' => 'Proyek Rekayasa Perangkat Lunak', 'semester' => 3],
            ['kode_mk' => 'SO', 'nama_praktikum' => 'Proyek Sistem Operasi', 'semester' => 3],
            ['kode_mk' => 'PBKK', 'nama_praktikum' => 'Proyek Berbasis Kerangka Kerja', 'semester' => 5],
        ] as $praktikum) {
            Praktikum::query()->updateOrCreate(
                ['kode_mk' => $praktikum['kode_mk']],
                [
                    'nama_praktikum' => $praktikum['nama_praktikum'],
                    'semester' => $praktikum['semester'],
                    'periode_akademik' => 'Ganjil',
                    'tahun_ajaran' => '2026/2027',
                    'koordinator_id' => $coordinator->id,
                ],
            );
        }
    }
}
