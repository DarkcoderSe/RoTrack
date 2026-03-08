<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\RobloxApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncRobloxAvatars implements ShouldQueue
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
    public function handle(RobloxApiService $robloxApiService): void
    {
        User::whereNotNull('roblox_verified_at')->chunk(100, function ($users) use ($robloxApiService) {
            foreach ($users as $user) {
                if (! $user->roblox_id) {
                    continue;
                }

                $newAvatarUrl = $robloxApiService->getUserAvatar((int) $user->roblox_id);

                if ($newAvatarUrl && $newAvatarUrl !== $user->roblox_avatar_url) {
                    $user->update(['roblox_avatar_url' => $newAvatarUrl]);

                    if ($user->robloxAccount) {
                        $user->robloxAccount->update([
                            'roblox_avatar_url' => $newAvatarUrl,
                            'last_synced_at' => now(),
                        ]);
                    }
                }
            }
        });

        Log::info('Daily Roblox avatar synchronization completed.');
    }
}
