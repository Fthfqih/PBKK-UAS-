<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'approval_status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function praktikumsAsCoordinator(): HasMany
    {
        return $this->hasMany(Praktikum::class, 'koordinator_id');
    }

    public function jadwalsAsAssistant(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'asisten_id');
    }

    public function submittedSwapRequests(): HasMany
    {
        return $this->hasMany(PermintaanTukar::class, 'pengaju_id');
    }

    public function receivedSwapRequests(): HasMany
    {
        return $this->hasMany(PermintaanTukar::class, 'penerima_id');
    }

    public function coordinatedSwapRequests(): HasMany
    {
        return $this->hasMany(PermintaanTukar::class, 'koordinator_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
