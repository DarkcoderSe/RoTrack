<?php

namespace App\Http\Controllers;

use App\Jobs\SyncUserPortfolio;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    public function __construct(protected PortfolioService $portfolioService) {}

    /**
     * Display the portfolio dashboard.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! $user->isRobloxVerified()) {
            return redirect()->route('roblox.verify');
        }

        $summary = $this->portfolioService->getUserPortfolioSummary($user);
        $topItems = $this->portfolioService->getTopItems($user);
        $history = $this->portfolioService->getPortfolioHistory($user, '30d');

        $lastSyncedAt = $user->robloxAccount?->last_synced_at;
        $needsSync = ! $lastSyncedAt || $lastSyncedAt->diffInHours(now()) >= 6;

        return Inertia::render('Dashboard/Index', [
            'summary' => $summary,
            'topItems' => $topItems,
            'history' => $history,
            'needsSync' => $needsSync,
        ]);
    }

    /**
     * Trigger a manual portfolio sync.
     */
    public function sync(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $robloxAccount = $user->robloxAccount;

        if (! $robloxAccount) {
            return response()->json(['message' => 'No Roblox account linked.'], 400);
        }

        if ($robloxAccount->sync_status === 'syncing') {
            return response()->json(['message' => 'Sync already in progress'], 409);
        }

        // Simple throttle: 1 sync per 5 minutes
        $lastSyncedAt = $robloxAccount->last_synced_at;
        if ($lastSyncedAt && $lastSyncedAt->addMinutes(5)->isFuture()) {
            $secondsRemaining = $lastSyncedAt->addMinutes(5)->diffInSeconds(now());

            return response()->json([
                'message' => "Please wait {$secondsRemaining} seconds before syncing again.",
            ], 429);
        }

        $robloxAccount->update(['sync_status' => 'syncing']);
        SyncUserPortfolio::dispatch($user);

        return response()->json([
            'message' => 'Sync started',
            'status' => 'syncing',
        ]);
    }

    /**
     * Get the current sync status.
     */
    public function syncStatus(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $robloxAccount = $user->robloxAccount;

        if (! $robloxAccount) {
            return response()->json(['status' => 'idle']);
        }

        $summary = $this->portfolioService->getUserPortfolioSummary($user);

        return response()->json([
            'status' => $robloxAccount->sync_status,
            'last_synced_at' => $robloxAccount->last_synced_at?->toIso8601String(),
            'total_items' => $summary['total_items'],
            'total_value' => $summary['total_value'],
        ]);
    }

    /**
     * Get portfolio history for a specific period.
     */
    public function history(Request $request): JsonResponse
    {
        $period = $request->query('period', '30d');
        $history = $this->portfolioService->getPortfolioHistory($request->user(), $period);

        return response()->json($history);
    }
}
