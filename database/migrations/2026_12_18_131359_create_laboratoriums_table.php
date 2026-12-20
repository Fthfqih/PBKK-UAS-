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
        if (! Schema::hasTable('laboratoriums')) {
            Schema::create('laboratoriums', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('laboratoriums')->exists()) {
            throw new LogicException('Laboratorium migration cannot be rolled back while laboratory data exists.');
        }

        Schema::dropIfExists('laboratoriums');
    }
};
