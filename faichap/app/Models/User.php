<?php

namespace App\Models;

use App\Enums\PartnerStatus;
use App\Support\Phone;
use App\Support\Roles;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'partner_id', 'is_active',
        'phone_verified_at', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Accès aux panels Filament : équipe FaiChap → admin, partenaires → partenaire. */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(Roles::STAFF),
            'partenaire' => $this->hasRole(Roles::PARTENAIRE)
                && $this->partner !== null
                && $this->partner->status !== PartnerStatus::Suspendu,
            default => false,
        };
    }

    /** Équipe FaiChap et restaurants : un code reçu par SMS ne suffit jamais, il faut le mot de passe. */
    public function requiresPassword(): bool
    {
        return $this->hasAnyRole([...Roles::STAFF, Roles::PARTENAIRE]);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function courier(): HasOne
    {
        return $this->hasOne(Courier::class);
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    /** Numéro au format international pour WhatsApp / SMS (Bénin : +229). */
    public function routeNotificationForWhatsapp(): string
    {
        return Phone::toInternational($this->phone);
    }

    public function routeNotificationForSms(): string
    {
        return Phone::toInternational($this->phone);
    }
}
