<?php

namespace App\Jobs;

use App\Models\PortfolioItem;
use App\Services\RobloxApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RefreshItemThumbnails implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    /**
     * Execute the job.
     */
    public function handle(RobloxApiService $robloxApiService): void
    {
        PortfolioItem::whereNull('thumbnail_url')
            ->chunk(100, function ($items) use ($robloxApiService) {
                $assetIds = $items->pluck('roblox_item_id')->unique()->toArray();
                $thumbnails = $robloxApiService->getBatchItemThumbnails($assetIds);

                foreach ($items as $item) {
                    if (isset($thumbnails[$item->roblox_item_id])) {
                        $item->update(['thumbnail_url' => $thumbnails[$item->roblox_item_id]]);
                    }
                }
            });

        Log::info('Portfolio item thumbnails refreshed.');
    }
}
