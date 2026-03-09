<?php

use App\Http\Controllers\Auth\RobloxAuthController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\RobloxVerificationController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::prefix('auth/roblox')->name('auth.roblox.')->group(function () {
    Route::get('/redirect', [RobloxAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [RobloxAuthController::class, 'callback'])->name('callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [PortfolioController::class, 'index'])->name('dashboard');

    Route::prefix('portfolio')->name('portfolio.')->group(function () {
        Route::post('/sync', [PortfolioController::class, 'sync'])->middleware('throttle:1,5')->name('sync');
        Route::get('/sync/status', [PortfolioController::class, 'syncStatus'])->name('sync.status');
        Route::get('/history', [PortfolioController::class, 'history'])->name('history');

        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::get('/items/{assetId}', [ItemController::class, 'show'])->name('items.show');
    });

    Route::prefix('roblox')->name('roblox.')->group(function () {
        Route::get('/verify', [RobloxVerificationController::class, 'show'])->name('verify');
        Route::post('/token/generate', [RobloxVerificationController::class, 'generateToken'])
            ->middleware('throttle:5,60')
            ->name('token.generate');
        Route::post('/verify', [RobloxVerificationController::class, 'verify'])
            ->middleware('throttle:10,1')
            ->name('verify.post');
        Route::delete('/unlink', [RobloxVerificationController::class, 'unlink'])->name('unlink');
    });
});

require __DIR__.'/settings.php';
