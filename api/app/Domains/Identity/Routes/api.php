<?php

declare(strict_types=1);

use App\Domains\Identity\Http\Controllers\AuthController;
use App\Domains\Identity\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 by IdentityServiceProvider. Login removed: riders authenticate
// via magic link or social auth (not password). Filament admin uses session login.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [MeController::class, 'show']);
});
