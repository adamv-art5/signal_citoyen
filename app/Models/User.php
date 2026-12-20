<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'telephone',
        'photo',
        'is_banned',
        'banned_until',
        'ban_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'banned_until' => 'datetime',
            'is_banned' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function signalements()
    {
        return $this->hasMany(Signalement::class);
    }

    public function commentaires()
    {
        return $this->hasMany(Commentaire::class);
    }

    public function historique()
    {
        return $this->hasMany(HistoriqueStatut::class);
    }

    public function isBanned(): bool
    {
        if (!$this->is_banned) return false;
        if ($this->banned_until && $this->banned_until->isPast()) {
            $this->update(['is_banned' => false, 'banned_until' => null, 'ban_reason' => null]);
            return false;
        }
        return true;
    }
}