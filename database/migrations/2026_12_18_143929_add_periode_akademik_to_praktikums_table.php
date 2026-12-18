<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('praktikums', 'periode_akademik')) {
            Schema::table('praktikums', function (Blueprint $table): void {
                $table->string('periode_akademik', 20)->nullable()->after('semester');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('praktikums', 'periode_akademik')) {
            return;
        }

        if (Schema::getConnection()->table('praktikums')->whereNotNull('periode_akademik')->exists()) {
            throw new LogicException('Rollback dihentikan karena periode akademik sudah digunakan pada data praktikum.');
        }

        Schema::table('praktikums', function (Blueprint $table): void {
            $table->dropColumn('periode_akademik');
        });
    }
};
