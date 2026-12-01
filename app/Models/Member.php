<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Member extends Authenticatable
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * Note: `is_admin` is deliberately left out — it is never set from
     * user input, only explicitly in code (seeders, console commands).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'surname',
        'email',
        'codice_fiscale',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'invite_code',
        'two_factor_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'invite_code_expiry' => 'datetime',
            'activated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'is_admin' => 'boolean',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null;
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_member')
            ->withPivot('joined_at');
    }

    /**
     * Le notifiche di dominio (Fase 8) — non quelle del canale
     * "database" di Illuminate\Notifications\Notifiable, inutilizzato qui.
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function supportedInitiatives(): BelongsToMany
    {
        return $this->belongsToMany(Initiative::class, 'initiative_supporters')
            ->withPivot('created_at');
    }
}
