<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'praktikum_id',
    'asisten_id',
    'laboratorium_id',
    'kelas',
    'hari',
    'tanggal',
    'waktu_mulai',
    'waktu_selesai',
    'ruang',
])]
class Jadwal extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function praktikum(): BelongsTo
    {
        return $this->belongsTo(Praktikum::class);
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asisten_id');
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class);
    }

    public function sourceSwapRequests(): HasMany
    {
        return $this->hasMany(PermintaanTukar::class, 'jadwal_asal_id');
    }

    public function targetSwapRequests(): HasMany
    {
        return $this->hasMany(PermintaanTukar::class, 'jadwal_tujuan_id');
    }
}
