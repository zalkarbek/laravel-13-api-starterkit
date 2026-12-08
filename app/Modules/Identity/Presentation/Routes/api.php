<?php

use App\Modules\Identity\Presentation\Http\Controllers\ProfileController;
use App\Modules\Identity\Presentation\Http\Controllers\RevokeCurrentTokenController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware('auth:sanctum')->name('api.')->group(function (): void {
    Route::get('/me', [ProfileController::class, 'show'])
        ->middleware(CheckAbilities::class.':profile:read')
        ->name('profile.show');

    Route::patch('/me', [ProfileController::class, 'update'])
        ->middleware(CheckAbilities::class.':profile:write')
        ->name('profile.update');

    Route::delete('/tokens/current', RevokeCurrentTokenController::class)
        ->name('tokens.revoke-current');
});
