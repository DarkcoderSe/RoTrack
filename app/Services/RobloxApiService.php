<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RobloxApiService
{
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
                    'userIds' => $robloxId,
                    'size' => '150x150',
                    'format' => 'Png',
                    'isCircular' => false,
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
}
