<?php

namespace Tests\Feature;

use App\Models\Laboratorium;
use App\Models\Praktikum;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PraktikumSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_seeding_requires_local_passwords(): void
    {
        config([
            'app.seed_passwords.coordinator' => null,
            'app.seed_passwords.assistant' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set SEED_COORDINATOR_PASSWORD');

        $this->seed(DatabaseSeeder::class);
    }

    public function test_praktikum_seeder_is_idempotent_and_uses_official_semesters(): void
    {
        config([
            'app.seed_passwords.coordinator' => 'test-coordinator-password',
            'app.seed_passwords.assistant' => 'test-assistant-password',
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('praktikums', 7);
        $this->assertSame(4, Laboratorium::query()->count());
        $this->assertDatabaseHas('praktikums', [
            'kode_mk' => 'Kompro',
            'nama_praktikum' => 'Proyek Komputer & Pemrograman',
            'semester' => 1,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);
        $this->assertDatabaseHas('praktikums', [
            'kode_mk' => 'PBKK',
            'semester' => 5,
            'periode_akademik' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);
        $this->assertSame(7, Praktikum::query()->distinct('kode_mk')->count('kode_mk'));
    }
}
