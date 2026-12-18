<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('jadwals', 'hari')) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->string('hari', 10)->nullable()->after('tanggal');
            });
        }

        DB::table('jadwals')
            ->whereNull('hari')
            ->orderBy('id')
            ->chunkById(100, function ($jadwals): void {
                foreach ($jadwals as $jadwal) {
                    DB::table('jadwals')
                        ->where('id', $jadwal->id)
                        ->update([
                            'hari' => Carbon::parse($jadwal->tanggal)->locale('id')->dayName,
                        ]);
                }
            });

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->date('tanggal')->nullable()->change();
        });

        $laboratoriumIndex = 'jadwals_laboratorium_id_hari_waktu_mulai_waktu_selesai_index';
        if (! Schema::hasIndex('jadwals', $laboratoriumIndex)) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->index([
                    'laboratorium_id',
                    'hari',
                    'waktu_mulai',
                    'waktu_selesai',
                ]);
            });
        }

        $assistantIndex = 'jadwals_asisten_id_hari_waktu_mulai_waktu_selesai_index';
        if (! Schema::hasIndex('jadwals', $assistantIndex)) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->index([
                    'asisten_id',
                    'hari',
                    'waktu_mulai',
                    'waktu_selesai',
                ]);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('jadwals')->exists()) {
            throw new LogicException('Migration jadwal mingguan tidak dapat di-rollback karena data jadwal sudah digunakan.');
        }

        if (Schema::hasIndex('jadwals', 'jadwals_laboratorium_id_hari_waktu_mulai_waktu_selesai_index')) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->dropIndex('jadwals_laboratorium_id_hari_waktu_mulai_waktu_selesai_index');
            });
        }

        if (Schema::hasIndex('jadwals', 'jadwals_asisten_id_hari_waktu_mulai_waktu_selesai_index')) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->dropIndex('jadwals_asisten_id_hari_waktu_mulai_waktu_selesai_index');
            });
        }

        if (Schema::hasColumn('jadwals', 'hari')) {
            Schema::table('jadwals', function (Blueprint $table): void {
                $table->dropColumn('hari');
            });
        }

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->date('tanggal')->nullable(false)->change();
        });
    }
};
