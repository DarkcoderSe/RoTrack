<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioItem extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'roblox_item_id',
        'name',
        'thumbnail_url',
        'rap',
        'value',
        'quantity',
        'is_limited',
        'is_limited_unique',
        'serial_number',
        'original_price',
        'asset_stock',
        'last_synced_at',
        'removed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_limited' => 'boolean',
            'is_limited_unique' => 'boolean',
            'last_synced_at' => 'datetime',
            'removed_at' => 'datetime',
            'rap' => 'integer',
            'value' => 'integer',
            'quantity' => 'integer',
            'original_price' => 'integer',
            'asset_stock' => 'integer',
        ];
    }

    /**
     * Get the user that owns the portfolio item.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\App\Models\User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
