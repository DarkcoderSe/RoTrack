<?php

use App\Models\PriceSnapshot;
use App\Models\RobloxAccount;
use App\Models\User;
use Illuminate\Support\Carbon;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('unverified authenticated users are redirected to roblox verification', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('roblox.verify'));
});

test('verified users can visit the dashboard with portfolio history', function () {
    $user = User::factory()->create([
        'roblox_id' => '123456',
        'roblox_username' => 'TestTrader',
        'roblox_verified_at' => now(),
    ]);

    RobloxAccount::query()->create([
        'user_id' => $user->id,
        'roblox_id' => '123456',
        'roblox_username' => 'TestTrader',
        'verified_at' => now(),
        'last_synced_at' => now()->subHour(),
        'sync_status' => 'success',
    ]);

    PriceSnapshot::query()->create([
        'user_id' => $user->id,
        'roblox_item_id' => null,
        'rap' => 10000,
        'recorded_at' => Carbon::now()->subDay(),
    ]);

    PriceSnapshot::query()->create([
        'user_id' => $user->id,
        'roblox_item_id' => null,
        'rap' => 12000,
        'recorded_at' => Carbon::now(),
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
});
