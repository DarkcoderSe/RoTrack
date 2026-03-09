<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'roblox_id',
        'roblox_username',
        'roblox_avatar_url',
        'roblox_verified_at',
        'plan',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the user's avatar.
     */
    public function getAvatarAttribute(): ?string
    {
        return $this->roblox_avatar_url;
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
            'two_factor_confirmed_at' => 'datetime',
            'roblox_verified_at' => 'datetime',
        ];
    }

    /**
     * Get the Roblox account associated with the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne<\App\Models\RobloxAccount, $this>
     */
    public function robloxAccount(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RobloxAccount::class);
    }

    /**
     * Get the verification tokens for the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\VerificationToken, $this>
     */
    public function verificationTokens(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VerificationToken::class);
    }

    /**
     * Determine if the user has a verified Roblox account.
     */
    public function isRobloxVerified(): bool
    {
        return $this->roblox_verified_at !== null;
    }

    /**
     * Get the user's current plan.
     */
    public function getPlan(): string
    {
        return $this->plan;
    }
}
