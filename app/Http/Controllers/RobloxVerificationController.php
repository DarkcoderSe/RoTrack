<?php

namespace App\Http\Controllers;

use App\Http\Requests\Roblox\UnlinkRequest;
use App\Http\Requests\Roblox\VerifyRequest;
use App\Models\RobloxAccount;
use App\Services\RobloxApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RobloxVerificationController extends Controller
{
    public function __construct(protected RobloxApiService $robloxApiService) {}

    /**
     * Show the Roblox verification page.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->isRobloxVerified()) {
            return redirect()->route('dashboard')->with('status', 'Your Roblox account is already verified.');
        }

        $activeToken = $user->verificationTokens()
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $activeToken) {
            DB::transaction(function () use ($user) {
                // Invalidate existing unused tokens
                $user->verificationTokens()
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);

                // Create new token
                $user->verificationTokens()->create([
                    'token' => strtoupper(Str::random(12)),
                    'expires_at' => now()->addMinutes(30),
                ]);
            });

            $activeToken = $user->verificationTokens()->latest()->first();
        }

        return Inertia::render('Roblox/Verify', [
            'activeToken' => [
                'token' => $activeToken->token,
                'expires_at' => $activeToken->expires_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Generate a new verification token for the user.
     *
     * @return \Illuminate\Http\JsonResponse|RedirectResponse
     */
    public function generateToken(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        DB::transaction(function () use ($user) {
            // Invalidate existing unused tokens
            $user->verificationTokens()
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            // Create new token
            $user->verificationTokens()->create([
                'token' => strtoupper(Str::random(12)),
                'expires_at' => now()->addMinutes(30),
            ]);
        });

        $newToken = $user->verificationTokens()->latest()->first();

        if ($request->wantsJson()) {
            return response()->json([
                'token' => $newToken->token,
                'expires_at' => $newToken->expires_at->toIso8601String(),
            ]);
        }

        return back()->with('status', 'New verification token generated.');
    }

    /**
     * Verify the user's Roblox account.
     */
    public function verify(VerifyRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $token = $user->verificationTokens()
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $token) {
            return back()->withErrors(['roblox_username' => 'No active verification token found. Please generate a new one.']);
        }

        // Increment attempts
        $token->increment('attempts');

        if ($token->attempts > 10) {
            $token->update(['used_at' => now()]);

            return back()->withErrors(['roblox_username' => 'Too many verification attempts. Please generate a new token.']);
        }

        // Get Roblox user
        $robloxUser = $this->robloxApiService->getUserByUsername($request->roblox_username);

        if (! $robloxUser) {
            return back()->withErrors(['roblox_username' => 'No Roblox account found with that username.']);
        }

        $robloxId = (int) $robloxUser['id'];

        // Check if this Roblox account is already linked to another RoTrack user
        $existingLink = RobloxAccount::where('roblox_id', (string) $robloxId)
            ->where('user_id', '!=', $user->id)
            ->first();

        if ($existingLink) {
            return back()->withErrors(['roblox_username' => 'This Roblox account is already linked to another RoTrack account.']);
        }

        // Verify token in description
        $isVerified = $this->robloxApiService->verifyTokenInDescription($robloxId, $token->token);

        if (! $isVerified) {
            return back()->withErrors([
                'roblox_username' => "Code not found in your Roblox profile description. Please add '{$token->token}' and try again.",
            ]);
        }

        // Fetch avatar
        $avatarUrl = $this->robloxApiService->getUserAvatar($robloxId);

        // Success: Link account
        DB::transaction(function () use ($user, $robloxUser, $robloxId, $avatarUrl, $token) {
            $token->update(['used_at' => now()]);

            RobloxAccount::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'roblox_id' => (string) $robloxId,
                    'roblox_username' => $robloxUser['name'],
                    'roblox_avatar_url' => $avatarUrl,
                    'roblox_profile_url' => "https://www.roblox.com/users/{$robloxId}/profile",
                    'account_created_at' => isset($robloxUser['created']) ? Carbon::parse($robloxUser['created']) : null,
                    'verified_at' => now(),
                    'is_active' => true,
                ]
            );

            $user->update([
                'roblox_id' => (string) $robloxId,
                'roblox_username' => $robloxUser['name'],
                'roblox_avatar_url' => $avatarUrl,
                'roblox_verified_at' => now(),
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Your Roblox account has been successfully linked and verified!');
    }

    /**
     * Unlink the Roblox account.
     */
    public function unlink(UnlinkRequest $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        DB::transaction(function () use ($user) {
            // Deactivate RobloxAccount
            $user->robloxAccount()->update(['is_active' => false]);

            // Clear roblox fields on user
            $user->update([
                'roblox_id' => null,
                'roblox_username' => null,
                'roblox_avatar_url' => null,
                'roblox_verified_at' => null,
            ]);

            // Invalidate all verification tokens
            $user->verificationTokens()->update(['used_at' => now()]);
        });

        return redirect()->route('profile.edit')->with('status', 'Roblox account unlinked successfully.');
    }
}
