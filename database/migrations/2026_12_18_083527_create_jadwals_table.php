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
        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('praktikum_id')
                ->constrained('praktikums')
                ->restrictOnDelete();
            $table->foreignId('asisten_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->date('tanggal');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('ruang');
            $table->timestamps();

            $table->index([
                'asisten_id',
                'tanggal',
                'waktu_mulai',
                'waktu_selesai',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwals');
    }
};
