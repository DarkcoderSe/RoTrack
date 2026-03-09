<?php

namespace App\Services;

use App\Exceptions\InventoryPrivateException;
use App\Models\PortfolioItem;
use App\Models\PriceSnapshot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    public function __construct(protected RobloxApiService $robloxApiService) {}

    /**
     * Sync user's Roblox inventory with their RoTrack portfolio.
     */
    public function syncUserPortfolio(User $user): array
    {
        $startTime = microtime(true);

        if (! $user->isRobloxVerified() || ! $user->roblox_id) {
            throw new \Exception('User does not have a verified Roblox account linked.');
        }

        try {
            $limitedItems = $this->robloxApiService->getUserLimitedItems((int) $user->roblox_id);
        } catch (InventoryPrivateException $e) {
            $user->robloxAccount()->update(['sync_status' => 'private']);

            return ['status' => 'private'];
        }

        $itemIdsInInventory = [];
        $newItemsCount = 0;
        $updatedItemsCount = 0;
        $totalValue = 0;

        foreach ($limitedItems as $item) {
            $robloxItemId = (string) $item['assetId'];
            $serialNumber = $item['serialNumber'] ? (string) $item['serialNumber'] : null;
            $rap = $item['recentAveragePrice'] ?? 0;
            $totalValue += $rap;

            // Tracking which items are in the current inventory sync
            // Use a composite key or just roblox_item_id + serial_number if unique instances
            $itemKey = $robloxItemId.($serialNumber ? '_'.$serialNumber : '');
            $itemIdsInInventory[] = $itemKey;

            $portfolioItem = PortfolioItem::where('user_id', $user->id)
                ->where('roblox_item_id', $robloxItemId)
                ->where('serial_number', $serialNumber)
                ->first();

            if (! $portfolioItem) {
                $newItemsCount++;
                $portfolioItem = new PortfolioItem([
                    'user_id' => $user->id,
                    'roblox_item_id' => $robloxItemId,
                    'serial_number' => $serialNumber,
                ]);
            } else {
                $updatedItemsCount++;
            }

            $portfolioItem->fill([
                'name' => $item['name'],
                'rap' => $rap,
                'quantity' => 1, // assets/collectibles endpoint returns individual instances
                'is_limited' => true,
                'is_limited_unique' => (bool) $serialNumber,
                'original_price' => $item['originalPrice'] ?? null,
                'asset_stock' => $item['assetStock'] ?? null,
                'last_synced_at' => now(),
                'removed_at' => null, // Ensure it's not marked as removed
            ]);

            $portfolioItem->save();
        }

        // Aggregate quantities for non-serial items if necessary,
        // but Roblox collectibles API returns each instance separately.
        // Let's handle "removed" items: items in DB with quantity > 0 but not in current sync.
        $this->markRemovedItems($user, $itemIdsInInventory);

        // Fetch missing thumbnails in batch
        $this->syncMissingThumbnails($user);

        // Update user avatar
        $newAvatarUrl = $this->robloxApiService->getUserAvatar((int) $user->roblox_id);
        if ($newAvatarUrl) {
            $user->update(['roblox_avatar_url' => $newAvatarUrl]);
        }

        // Record snapshot
        $this->recordPortfolioSnapshot($user);

        $user->robloxAccount()->update([
            'last_synced_at' => now(),
            'sync_status' => 'success',
        ]);

        $durationMs = (int) ((microtime(true) - $startTime) * 1000);

        return [
            'status' => 'success',
            'total_items' => count($limitedItems),
            'total_value' => $totalValue,
            'new_items' => $newItemsCount,
            'updated_items' => $updatedItemsCount,
            'sync_duration_ms' => $durationMs,
        ];
    }

    /**
     * Mark items no longer in inventory as removed.
     */
    protected function markRemovedItems(User $user, array $itemIdsInInventory): void
    {
        // This is tricky because we used a composite key in memory but DB has separate columns.
        // Let's iterate and mark.
        PortfolioItem::where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->whereNull('removed_at')
            ->get()
            ->each(function ($item) use ($itemIdsInInventory) {
                $key = $item->roblox_item_id.($item->serial_number ? '_'.$item->serial_number : '');
                if (! in_array($key, $itemIdsInInventory)) {
                    $item->update([
                        'quantity' => 0,
                        'removed_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Fetch and update missing thumbnails for user's portfolio items.
     */
    protected function syncMissingThumbnails(User $user): void
    {
        $missingItems = PortfolioItem::where('user_id', $user->id)
            ->whereNull('thumbnail_url')
            ->get();

        if ($missingItems->isEmpty()) {
            return;
        }

        $assetIds = $missingItems->pluck('roblox_item_id')->unique()->toArray();
        $thumbnails = $this->robloxApiService->getBatchItemThumbnails($assetIds);

        foreach ($missingItems as $item) {
            if (isset($thumbnails[$item->roblox_item_id])) {
                $item->update(['thumbnail_url' => $thumbnails[$item->roblox_item_id]]);
            }
        }
    }

    /**
     * Record a portfolio value snapshot and individual item snapshots.
     */
    public function recordPortfolioSnapshot(User $user): void
    {
        $activeItems = PortfolioItem::where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->get();

        $totalValue = $activeItems->sum(fn ($item) => $item->rap * $item->quantity);

        // Portfolio-level snapshot
        PriceSnapshot::create([
            'user_id' => $user->id,
            'roblox_item_id' => null,
            'rap' => $totalValue,
            'recorded_at' => now(),
        ]);

        // Individual item snapshots (only if RAP changed)
        foreach ($activeItems as $item) {
            $lastSnapshot = PriceSnapshot::where('user_id', $user->id)
                ->where('roblox_item_id', $item->roblox_item_id)
                ->latest('recorded_at')
                ->first();

            if (! $lastSnapshot || $lastSnapshot->rap !== $item->rap) {
                PriceSnapshot::create([
                    'user_id' => $user->id,
                    'roblox_item_id' => $item->roblox_item_id,
                    'rap' => $item->rap,
                    'recorded_at' => now(),
                ]);
            }
        }
    }

    /**
     * Get user's portfolio summary statistics.
     */
    public function getUserPortfolioSummary(User $user): array
    {
        $activeItems = PortfolioItem::where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->get();

        $totalValue = $activeItems->sum(fn ($item) => $item->rap * $item->quantity);
        $totalItemsCount = $activeItems->sum('quantity');
        $uniqueCount = $activeItems->unique('roblox_item_id')->count();

        $now = now();
        $snapshot24h = PriceSnapshot::where('user_id', $user->id)
            ->whereNull('roblox_item_id')
            ->where('recorded_at', '<=', $now->subDay())
            ->latest('recorded_at')
            ->first();

        $snapshot7d = PriceSnapshot::where('user_id', $user->id)
            ->whereNull('roblox_item_id')
            ->where('recorded_at', '<=', $now->subDays(7))
            ->latest('recorded_at')
            ->first();

        $value24h = $snapshot24h ? $snapshot24h->rap : $totalValue;
        $value7d = $snapshot7d ? $snapshot7d->rap : $totalValue;

        $change24h = $totalValue - $value24h;
        $change7d = $totalValue - $value7d;

        $percent24h = $value24h > 0 ? ($change24h / $value24h) * 100 : 0;
        $percent7d = $value7d > 0 ? ($change7d / $value7d) * 100 : 0;

        return [
            'total_value' => (int) $totalValue,
            'total_items' => (int) $totalItemsCount,
            'unique_items' => (int) $uniqueCount,
            'value_change_24h' => (int) $change24h,
            'value_change_7d' => (int) $change7d,
            'value_change_percent_24h' => round($percent24h, 2),
            'value_change_percent_7d' => round($percent7d, 2),
            'last_synced_at' => $user->robloxAccount?->last_synced_at?->toIso8601String(),
            'inventory_private' => $user->robloxAccount?->sync_status === 'private',
            'sync_status' => $user->robloxAccount?->sync_status ?? 'idle',
        ];
    }

    /**
     * Get portfolio history data for charts.
     */
    public function getPortfolioHistory(User $user, string $period = '30d'): array
    {
        $days = match ($period) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365,
            default => 30,
        };

        $startDate = $period === 'all' ? Carbon::create(2020, 1, 1) : now()->subDays($days)->startOfDay();

        $snapshots = PriceSnapshot::where('user_id', $user->id)
            ->whereNull('roblox_item_id')
            ->where('recorded_at', '>=', $startDate)
            ->orderBy('recorded_at', 'asc')
            ->get();

        if ($snapshots->isEmpty()) {
            return [];
        }

        $history = [];
        $currentDate = $snapshots->first()->recorded_at->startOfDay();
        $endDate = now()->startOfDay();
        $daysToFill = $currentDate->diffInDays($endDate);
        $lastValue = 0;

        $snapshotsByDate = [];
        foreach ($snapshots as $snapshot) {
            $snapshotsByDate[$snapshot->recorded_at->toDateString()] = (int) $snapshot->rap;
        }

        for ($dayOffset = 0; $dayOffset <= $daysToFill; $dayOffset++) {
            $date = $currentDate->addDays($dayOffset);
            $dateKey = $date->toDateString();

            if (array_key_exists($dateKey, $snapshotsByDate)) {
                $lastValue = $snapshotsByDate[$dateKey];
            }

            $history[] = [
                'date' => $dateKey,
                'value' => $lastValue,
            ];
        }

        return $history;
    }

    /**
     * Get user's top items by value.
     */
    public function getTopItems(User $user, int $limit = 5): array
    {
        $items = PortfolioItem::where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->orderByDesc('rap')
            ->limit($limit)
            ->get();

        $result = [];
        foreach ($items as $item) {
            $snapshot7d = PriceSnapshot::where('user_id', $user->id)
                ->where('roblox_item_id', $item->roblox_item_id)
                ->where('recorded_at', '<=', now()->subDays(7))
                ->latest('recorded_at')
                ->first();

            $oldRap = $snapshot7d ? $snapshot7d->rap : $item->rap;
            $valueChange = $item->rap - $oldRap;

            $result[] = [
                'roblox_item_id' => $item->roblox_item_id,
                'name' => $item->name,
                'rap' => $item->rap,
                'thumbnail_url' => $item->thumbnail_url,
                'quantity' => $item->quantity,
                'value_change' => $valueChange,
                'serial_number' => $item->serial_number,
            ];
        }

        return $result;
    }
}
