<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('jadwals', 'laboratorium_id')) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->foreignId('laboratorium_id')
                    ->nullable()
                    ->constrained('laboratoriums')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('jadwals', 'kelas')) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->string('kelas')->nullable();
            });
        }

        $indexName = 'jadwals_laboratorium_id_tanggal_waktu_mulai_waktu_selesai_index';

        if (! Schema::hasIndex('jadwals', $indexName)) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->index([
                    'laboratorium_id',
                    'tanggal',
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
            throw new LogicException('Booking fields migration cannot be rolled back while jadwal data exists.');
        }

        Schema::table('jadwals', function (Blueprint $table) {
            $table->dropIndex('jadwals_laboratorium_id_tanggal_waktu_mulai_waktu_selesai_index');
            $table->dropForeign(['laboratorium_id']);
            $table->dropColumn(['laboratorium_id', 'kelas']);
        });
    }
};
