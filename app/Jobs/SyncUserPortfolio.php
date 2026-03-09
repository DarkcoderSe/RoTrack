<?php

namespace App\Jobs;

use App\Exceptions\InventoryPrivateException;
use App\Models\User;
use App\Services\PortfolioService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncUserPortfolio implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var int
     */
    public $backoff = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(public User $user) {}

    /**
     * Execute the job.
     */
    public function handle(PortfolioService $portfolioService): void
    {
        try {
            $portfolioService->syncUserPortfolio($this->user);
        } catch (InventoryPrivateException $e) {
            $this->user->robloxAccount()->update(['sync_status' => 'private']);
            Log::warning("Sync failed for user {$this->user->id}: Inventory is private.");
        } catch (\Exception $e) {
            Log::error("Sync failed for user {$this->user->id}: {$e->getMessage()}");
            $this->user->robloxAccount()->update(['sync_status' => 'failed']);
            throw $e;
        }
    }
}
