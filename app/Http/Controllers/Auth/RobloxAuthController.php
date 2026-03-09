<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RobloxAccount;
use App\Models\User;
use App\Services\RobloxApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RobloxAuthController extends Controller
{
    public function __construct(protected RobloxApiService $robloxApiService) {}

    /**
     * Redirect the user to the Roblox authentication page.
     */
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $pkce = $this->robloxApiService->generatePkcePair();

        $request->session()->put('roblox_oauth_state', $state);
        $request->session()->put('roblox_oauth_verifier', $pkce['verifier']);

        $url = $this->robloxApiService->getAuthorizationUrl($state, $pkce['challenge']);

        return redirect()->away($url);
    }

    /**
     * Handle the Roblox authentication callback.
     */
    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull('roblox_oauth_state');
        $verifier = $request->session()->pull('roblox_oauth_verifier');

        if (empty($state) || $state !== $request->query('state')) {
            return redirect()->route('login')->withErrors(['roblox' => 'Invalid state. Please try again.']);
        }

        $code = $request->query('code');

        if (empty($code)) {
            return redirect()->route('login')->withErrors(['roblox' => 'Authorization failed.']);
        }

        $tokens = $this->robloxApiService->exchangeCodeForTokens($code, $verifier);

        if (! $tokens) {
            return redirect()->route('login')->withErrors(['roblox' => 'Failed to exchange authorization code for tokens.']);
        }

        $userInfo = $this->robloxApiService->getUserInfo($tokens['access_token']);

        if (! $userInfo) {
            return redirect()->route('login')->withErrors(['roblox' => 'Failed to fetch user information from Roblox.']);
        }

        $robloxId = (string) $userInfo['sub'];
        $email = $userInfo['email'] ?? null;
        $username = $userInfo['preferred_username'] ?? $userInfo['nickname'] ?? $userInfo['name'];
        $avatarUrl = $userInfo['picture'] ?? null;
        $emailVerified = $userInfo['email_verified'] ?? false;

        if (! $avatarUrl) {
            $avatarUrl = $this->robloxApiService->getUserAvatar((int) $robloxId);
        }

        /** @var User|null $user */
        $user = User::where('roblox_id', $robloxId)->first();

        if (! $user && $email) {
            $user = User::where('email', $email)->first();
        }

        try {
            DB::transaction(function () use (&$user, $robloxId, $email, $username, $avatarUrl, $tokens, $userInfo, $emailVerified) {
                if (! $user) {
                    $user = User::create([
                        'name' => $username,
                        'email' => $email ?? "roblox_{$robloxId}@rotrack.local",
                        'email_verified_at' => $emailVerified ? now() : null,
                        'password' => bcrypt(Str::random(32)),
                        'roblox_id' => $robloxId,
                        'roblox_username' => $username,
                        'roblox_avatar_url' => $avatarUrl,
                        'roblox_verified_at' => now(),
                    ]);
                } else {
                    $user->update([
                        'roblox_id' => $robloxId,
                        'roblox_username' => $username,
                        'roblox_avatar_url' => $avatarUrl,
                        'roblox_verified_at' => now(),
                    ]);

                    if ($emailVerified && ! $user->email_verified_at) {
                        $user->update(['email_verified_at' => now()]);
                    }
                }

                RobloxAccount::updateOrCreate(
                    ['roblox_id' => $robloxId],
                    [
                        'user_id' => $user->id,
                        'roblox_username' => $username,
                        'roblox_avatar_url' => $avatarUrl,
                        'roblox_profile_url' => $userInfo['profile'] ?? "https://www.roblox.com/users/{$robloxId}/profile",
                        'account_created_at' => isset($userInfo['created_at']) ? Carbon::parse($userInfo['created_at']) : null,
                        'verified_at' => now(),
                        'is_active' => true,
                        'access_token' => $tokens['access_token'],
                        'refresh_token' => $tokens['refresh_token'] ?? null,
                        'token_expires_at' => now()->addSeconds($tokens['expires_in']),
                        'last_synced_at' => now(),
                    ]
                );
            });

            Auth::login($user, true);

            return redirect()->intended(route('dashboard'));
        } catch (\Exception $e) {
            Log::error('Failed to authenticate with Roblox', [
                'error' => $e->getMessage(),
                'roblox_id' => $robloxId,
            ]);

            return redirect()->route('login')->withErrors(['roblox' => 'An error occurred during authentication.']);
        }
    }
}
