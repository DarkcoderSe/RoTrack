<?php

use App\Models\RobloxAccount;
use App\Models\User;
use App\Services\RobloxApiService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

use function Pest\Laravel\get;
use function Pest\Laravel\mock;

beforeEach(function () {
    $this->robloxApiService = mock(RobloxApiService::class);
});

it('redirects to Roblox authorization URL', function () {
    $state = Str::random(40);
    $verifier = Str::random(64);
    $challenge = 'challenge';

    $this->robloxApiService->shouldReceive('generatePkcePair')
        ->once()
        ->andReturn(['verifier' => $verifier, 'challenge' => $challenge]);

    $this->robloxApiService->shouldReceive('getAuthorizationUrl')
        ->once()
        ->with(\Mockery::type('string'), $challenge)
        ->andReturn('https://apis.roblox.com/oauth/v1/authorize?url');

    $response = get(route('auth.roblox.redirect'));

    $response->assertRedirect('https://apis.roblox.com/oauth/v1/authorize?url');

    expect(Session::get('roblox_oauth_verifier'))->toBe($verifier);
    expect(Session::get('roblox_oauth_state'))->not->toBeEmpty();
});

it('fails callback if state is invalid', function () {
    Session::put('roblox_oauth_state', 'valid-state');

    $response = get(route('auth.roblox.callback', ['state' => 'invalid-state', 'code' => 'code']));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors(['roblox' => 'Invalid state. Please try again.']);
});

it('authenticates user via Roblox callback', function () {
    $state = 'valid-state';
    $verifier = 'valid-verifier';
    $code = 'auth-code';

    Session::put('roblox_oauth_state', $state);
    Session::put('roblox_oauth_verifier', $verifier);

    $tokens = [
        'access_token' => 'access-token',
        'refresh_token' => 'refresh-token',
        'expires_in' => 3600,
    ];

    $userInfo = [
        'sub' => '123456',
        'email' => 'roblox@example.com',
        'preferred_username' => 'RobloxUser',
        'picture' => 'https://example.com/avatar.png',
        'profile' => 'https://www.roblox.com/users/123456/profile',
    ];

    $this->robloxApiService->shouldReceive('exchangeCodeForTokens')
        ->once()
        ->with($code, $verifier)
        ->andReturn($tokens);

    $this->robloxApiService->shouldReceive('getUserInfo')
        ->once()
        ->with('access-token')
        ->andReturn($userInfo);

    $response = get(route('auth.roblox.callback', ['state' => $state, 'code' => $code]));

    $response->assertRedirect(route('dashboard'));

    $user = User::where('roblox_id', '123456')->first();
    expect($user)->not->toBeNull();
    expect($user->name)->toBe('RobloxUser');
    expect($user->email)->toBe('roblox@example.com');

    expect(Auth::user()->id)->toBe($user->id);

    $robloxAccount = RobloxAccount::where('roblox_id', '123456')->first();
    expect($robloxAccount)->not->toBeNull();
    expect($robloxAccount->access_token)->toBe('access-token');
});

it('links existing user by email if roblox_id not found', function () {
    $existingUser = User::factory()->create(['email' => 'roblox@example.com']);

    $state = 'valid-state';
    $verifier = 'valid-verifier';
    $code = 'auth-code';

    Session::put('roblox_oauth_state', $state);
    Session::put('roblox_oauth_verifier', $verifier);

    $tokens = [
        'access_token' => 'access-token',
        'refresh_token' => 'refresh-token',
        'expires_in' => 3600,
    ];

    $userInfo = [
        'sub' => '123456',
        'email' => 'roblox@example.com',
        'preferred_username' => 'RobloxUser',
    ];

    $this->robloxApiService->shouldReceive('exchangeCodeForTokens')->andReturn($tokens);
    $this->robloxApiService->shouldReceive('getUserInfo')->andReturn($userInfo);

    $response = get(route('auth.roblox.callback', ['state' => $state, 'code' => $code]));

    $response->assertRedirect(route('dashboard'));

    expect(Auth::user()->id)->toBe($existingUser->id);
    expect($existingUser->fresh()->roblox_id)->toBe('123456');
});
