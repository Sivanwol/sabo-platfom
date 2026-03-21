<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/impersonation/take/{user}', [ImpersonationController::class, 'take'])
        ->name('platform.impersonation.start');
    Route::get('/impersonation/leave', [ImpersonationController::class, 'leave'])
        ->name('platform.impersonation.leave');
});

Route::get('/', HomeController::class)->name('home');
