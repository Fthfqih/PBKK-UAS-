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
        Schema::create('permintaan_tukars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaju_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('penerima_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('koordinator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('jadwal_asal_id')
                ->constrained('jadwals')
                ->restrictOnDelete();
            $table->foreignId('jadwal_tujuan_id')
                ->constrained('jadwals')
                ->restrictOnDelete();
            $table->timestamp('tanggal_pengajuan')->useCurrent();
            $table->string('status')->default('pending_receiver')->index();
            $table->text('alasan');
            $table->text('catatan_koordinator')->nullable();
            $table->timestamps();

            $table->index(['pengaju_id', 'status']);
            $table->index(['penerima_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permintaan_tukars');
    }
};
