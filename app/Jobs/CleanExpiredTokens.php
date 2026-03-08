<?php

namespace App\Jobs;

use App\Models\VerificationToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CleanExpiredTokens implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $deleted = VerificationToken::where('expires_at', '<', now())
            ->whereNull('used_at')
            ->delete();

        if ($deleted > 0) {
            Log::info("Cleaned up {$deleted} expired Roblox verification tokens.");
        }
    }
}
