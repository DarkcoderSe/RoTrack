<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RobloxAccount extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'roblox_id',
        'roblox_username',
        'roblox_avatar_url',
        'roblox_profile_url',
        'account_created_at',
        'verified_at',
        'last_synced_at',
        'is_active',
        'access_token',
        'refresh_token',
        'token_expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_created_at' => 'datetime',
            'verified_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'is_active' => 'boolean',
            'token_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the Roblox account.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine if the access token is expired.
     */
    public function isTokenExpired(): bool
    {
        return $this->token_expires_at === null || $this->token_expires_at->isPast();
    }

    /**
     * Refresh the access token.
     */
    public function refreshAccessToken(\App\Services\RobloxApiService $apiService): bool
    {
        if (! $this->refresh_token) {
            return false;
        }

        $tokens = $apiService->refreshTokens($this->refresh_token);

        if (! $tokens) {
            return false;
        }

        $this->update([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $this->refresh_token,
            'token_expires_at' => now()->addSeconds($tokens['expires_in']),
        ]);

        return true;
    }
}
