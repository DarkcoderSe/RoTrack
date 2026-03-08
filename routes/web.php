<?php

use App\Http\Controllers\RobloxVerificationController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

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
