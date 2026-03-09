<?php

namespace App\Services;

use App\Exceptions\InventoryPrivateException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RobloxApiService
{
    private const OAUTH_BASE_URL = 'https://apis.roblox.com/oauth/v1';

    /**
     * Get the Roblox OAuth authorization URL.
     */
    public function getAuthorizationUrl(string $state, string $codeChallenge): string
    {
        $clientId = config('services.roblox.client_id');
        $redirectUri = config('services.roblox.redirect');
        $scopes = 'openid profile email';

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'scope' => $scopes,
            'response_type' => 'code',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return self::OAUTH_BASE_URL.'/authorize?'.$query;
    }

    /**
     * Exchange the authorization code for access and refresh tokens.
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier): ?array
    {
        try {
            $response = Http::asForm()->post(self::OAUTH_BASE_URL.'/token', [
                'client_id' => config('services.roblox.client_id'),
                'client_secret' => config('services.roblox.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => config('services.roblox.redirect'),
                'code_verifier' => $codeVerifier,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Roblox OAuth token exchange failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::error('Roblox OAuth token exchange exception', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Refresh the access token using a refresh token.
     */
    public function refreshTokens(string $refreshToken): ?array
    {
        try {
            $response = Http::asForm()->post(self::OAUTH_BASE_URL.'/token', [
                'client_id' => config('services.roblox.client_id'),
                'client_secret' => config('services.roblox.client_secret'),
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Roblox OAuth token refresh failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::error('Roblox OAuth token refresh exception', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Get the authenticated user's information.
     */
    public function getUserInfo(string $accessToken): ?array
    {
        try {
            $response = Http::withToken($accessToken)
                ->get(self::OAUTH_BASE_URL.'/userinfo');

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Roblox OAuth userinfo failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::error('Roblox OAuth userinfo exception', [
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Generate PKCE code verifier and challenge.
     */
    public function generatePkcePair(): array
    {
        $verifier = Str::random(64);
        $challenge = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(hash('sha256', $verifier, true)));

        return [
            'verifier' => $verifier,
            'challenge' => $challenge,
        ];
    }

    /**
     * Get a Roblox user by their username.
     */
    public function getUserByUsername(string $username): ?array
    {
        try {
            $response = Http::timeout(10)
                ->retry(1, 0, function (\Exception $exception) {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException;
                })
                ->post('https://users.roblox.com/v1/usernames/users', [
                    'usernames' => [$username],
                    'excludeBannedUsers' => true,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return $data['data'][0] ?? null;
            }

            Log::warning('Roblox API getUserByUsername failed', [
                'username' => $username,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Roblox API getUserByUsername exception', [
                'username' => $username,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Get a Roblox user by their ID.
     */
    public function getUserById(int $robloxId): ?array
    {
        try {
            $response = Http::timeout(10)
                ->retry(1, 0, function (\Exception $exception) {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException;
                })
                ->get("https://users.roblox.com/v1/users/{$robloxId}");

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Roblox API getUserById failed', [
                'robloxId' => $robloxId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Roblox API getUserById exception', [
                'robloxId' => $robloxId,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Get a Roblox user's profile description.
     */
    public function getUserProfileDescription(int $robloxId): ?string
    {
        $user = $this->getUserById($robloxId);

        return $user['description'] ?? null;
    }

    /**
     * Get a Roblox user's avatar headshot URL.
     */
    public function getUserAvatar(int $robloxId): ?string
    {
        try {
            $response = Http::timeout(10)
                ->retry(1, 0, function (\Exception $exception) {
                    return $exception instanceof \Illuminate\Http\Client\ConnectionException;
                })
                ->get('https://thumbnails.roblox.com/v1/users/avatar-headshot', [
                    'userIds' => (string) $robloxId,
                    'size' => '150x150',
                    'format' => 'Png',
                    'isCircular' => 'false',
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return $data['data'][0]['imageUrl'] ?? null;
            }

            Log::warning('Roblox API getUserAvatar failed', [
                'robloxId' => $robloxId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Roblox API getUserAvatar exception', [
                'robloxId' => $robloxId,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Verify if a token exists in a Roblox user's profile description.
     */
    public function verifyTokenInDescription(int $robloxId, string $token): bool
    {
        $description = $this->getUserProfileDescription($robloxId);

        if ($description === null) {
            return false;
        }

        return str_contains(strtolower($description), strtolower($token));
    }

    /**
     * Get user's limited items from Roblox inventory.
     */
    public function getUserLimitedItems(int $robloxId): array
    {
        $items = [];
        $cursor = null;
        $pages = 0;

        try {
            do {
                $response = Http::timeout(10)
                    ->retry(1, 2000, function (\Exception $exception, $request) {
                        return $exception instanceof \Illuminate\Http\Client\ConnectionException || $exception->getCode() === 429;
                    })
                    ->get("https://inventory.roblox.com/v1/users/{$robloxId}/assets/collectibles", [
                        'assetType' => 'All',
                        'limit' => 100,
                        'cursor' => $cursor,
                    ]);

                if ($response->status() === 403) {
                    throw new InventoryPrivateException;
                }

                if ($response->status() === 404) {
                    return [];
                }

                if ($response->status() === 429) {
                    // One retry already handled by retry() helper if configured correctly,
                    // but manual retry once more just in case.
                    sleep(2);
                    $response = Http::timeout(10)->get("https://inventory.roblox.com/v1/users/{$robloxId}/assets/collectibles", [
                        'assetType' => 'All',
                        'limit' => 100,
                        'cursor' => $cursor,
                    ]);
                }

                if (! $response->successful()) {
                    Log::warning('Roblox API getUserLimitedItems page failure', [
                        'robloxId' => $robloxId,
                        'status' => $response->status(),
                        'page' => $pages + 1,
                    ]);
                    break;
                }

                $data = $response->json();
                $items = array_merge($items, $data['data']);
                $cursor = $data['nextPageCursor'] ?? null;
                $pages++;

            } while ($cursor !== null);

            Log::info('Roblox inventory sync completed', [
                'robloxId' => $robloxId,
                'total_items' => count($items),
                'pages_fetched' => $pages,
            ]);

        } catch (InventoryPrivateException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::warning('Roblox API getUserLimitedItems exception', [
                'robloxId' => $robloxId,
                'message' => $e->getMessage(),
            ]);
        }

        return $items;
    }

    /**
     * Get item resale details.
     */
    public function getItemDetails(int $assetId): ?array
    {
        try {
            $response = Http::timeout(10)->get("https://economy.roblox.com/v1/assets/{$assetId}/resale-data");

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Roblox API getItemDetails failed', [
                'assetId' => $assetId,
                'status' => $response->status(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Roblox API getItemDetails exception', [
                'assetId' => $assetId,
                'message' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Get item thumbnail URL.
     */
    public function getItemThumbnail(int $assetId): ?string
    {
        $thumbnails = $this->getBatchItemThumbnails([$assetId]);

        return $thumbnails[$assetId] ?? null;
    }

    /**
     * Get thumbnails for a batch of items.
     */
    public function getBatchItemThumbnails(array $assetIds): array
    {
        $results = array_fill_keys($assetIds, null);
        $chunks = array_chunk($assetIds, 100);

        foreach ($chunks as $chunk) {
            try {
                $response = Http::timeout(10)->get('https://thumbnails.roblox.com/v1/assets', [
                    'assetIds' => implode(',', $chunk),
                    'size' => '150x150',
                    'format' => 'Png',
                    'isCircular' => 'false',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    foreach ($data['data'] as $item) {
                        $results[$item['targetId']] = $item['imageUrl'];
                    }
                } else {
                    Log::warning('Roblox API getBatchItemThumbnails failed', [
                        'chunk' => $chunk,
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Roblox API getBatchItemThumbnails exception', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $results;
    }
}
