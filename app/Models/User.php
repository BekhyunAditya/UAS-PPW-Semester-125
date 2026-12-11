<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'nim',
    'no_whatsapp',
    'angkatan',
    'jabatan',
    'id_divisi',
    'must_change_password',
    'role',
    'status',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'must_change_password' => 'boolean',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'id_divisi');
    }

    public function registration(): HasOne
    {
        return $this->hasOne(Pendaftaran::class, 'id_user');
    }

    public function createdMeetings(): HasMany
    {
        return $this->hasMany(Rapat::class, 'dibuat_oleh');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_user');
    }

    public function recordedAttendances(): HasMany
    {
        return $this->hasMany(Absensi::class, 'dicatat_oleh');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Pengumuman::class, 'dibuat_oleh');
    }

    public function workPrograms(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'dibuat_oleh');
    }
}
