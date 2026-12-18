<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pengaju_id',
    'penerima_id',
    'koordinator_id',
    'jadwal_asal_id',
    'jadwal_tujuan_id',
    'tanggal_pengajuan',
    'status',
    'alasan',
    'catatan_koordinator',
])]
class PermintaanTukar extends Model
{
    public const STATUS_PENDING_RECEIVER = 'pending_receiver';

    public const STATUS_PENDING_COORDINATOR = 'pending_coordinator';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING_RECEIVER,
            self::STATUS_PENDING_COORDINATOR,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_RECEIVER => 'Menunggu penerima',
            self::STATUS_PENDING_COORDINATOR => 'Menunggu koordinator',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Status tidak diketahui',
        };
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_RECEIVER, self::STATUS_PENDING_COORDINATOR => 'bg-amber-50 text-amber-700',
            self::STATUS_APPROVED => 'bg-teal-50 text-teal-700',
            self::STATUS_REJECTED => 'bg-rose-50 text-rose-700',
            self::STATUS_CANCELLED => 'bg-slate-100 text-slate-600',
            default => 'bg-slate-100 text-slate-600',
        };
    }

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengaju_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function sourceSchedule(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_asal_id');
    }

    public function targetSchedule(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_tujuan_id');
    }
}
