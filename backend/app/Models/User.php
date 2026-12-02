<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const EMPLOYEE = 'EMPLOYEE';

    public const MANAGER = 'MANAGER';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'team_id',
        'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function isManager(): bool
    {
        return $this->role === self::MANAGER;
    }

    /** What login and /api/auth/me return (the same shape as the Java version, so React works with both). */
    public function toMeArray(): array
    {
        return [
            'id' => $this->id,
            'fullName' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'teamName' => $this->team?->name ?? '',
        ];
    }
}
