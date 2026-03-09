<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\PortfolioService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class TakePortfolioSnapshots implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct() {}

    /**
     * Execute the job.
     */
    public function handle(PortfolioService $portfolioService): void
    {
        User::whereNotNull('roblox_verified_at')
            ->chunk(50, function ($users) use ($portfolioService) {
                foreach ($users as $user) {
                    try {
                        $portfolioService->recordPortfolioSnapshot($user);
                    } catch (\Exception $e) {
                        Log::error("Failed to record snapshot for user {$user->id}: {$e->getMessage()}");
                    }
                }
            });

        Log::info('Portfolio snapshots recorded for all users.');
    }
}
