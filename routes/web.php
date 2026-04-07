<?php

use App\Http\Controllers\Api\V1\Auth\ForgotPublicPasswordController;
use App\Http\Controllers\Api\V1\Auth\LoginPublicUserController;
use App\Http\Controllers\Api\V1\Auth\LogoutPublicUserController;
use App\Http\Controllers\Api\V1\Auth\RegisterPublicUserController;
use App\Http\Controllers\Api\V1\Auth\ResetPublicPasswordController;
use App\Http\Controllers\Api\V1\Messaging\InboxController as MessagingInboxController;
use App\Http\Controllers\Api\V1\Messaging\LaunchCampaignController;
use App\Http\Controllers\Api\V1\Messaging\MarkRoomReadController;
use App\Http\Controllers\Api\V1\Messaging\RoomIndexController;
use App\Http\Controllers\Api\V1\Messaging\RoomShowController;
use App\Http\Controllers\Api\V1\Messaging\SegmentPreviewController;
use App\Http\Controllers\Api\V1\Messaging\StoreMessageController;
use App\Http\Controllers\Api\V1\Messaging\VotePollController;
use App\Http\Controllers\Auth\PublicAuthPageController;
use App\Http\Controllers\Auth\VerifyPublicEmailController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [PublicAuthPageController::class, 'login'])->name('platform.auth.login');
    Route::get('/register', [PublicAuthPageController::class, 'register'])->name('platform.auth.register');
    Route::get('/forgot-password', [PublicAuthPageController::class, 'forgotPassword'])->name('platform.auth.password.request');
    Route::get('/reset-password/{token}', [PublicAuthPageController::class, 'resetPassword'])->name('platform.auth.password.reset.form');
    Route::get('/verify-email', [PublicAuthPageController::class, 'verifyNotice'])->name('platform.auth.verification.notice');

    Route::prefix('api/v1/public-auth')
        ->name('api.v1.public-auth.')
        ->group(function (): void {
            Route::post('/register', RegisterPublicUserController::class)->name('register');
            Route::post('/login', LoginPublicUserController::class)->name('login');
            Route::post('/forgot-password', ForgotPublicPasswordController::class)->name('forgot-password');
            Route::post('/reset-password', ResetPublicPasswordController::class)->name('reset-password');
        });
});

Route::get('/email/verify/{user}/{hash}', VerifyPublicEmailController::class)
    ->middleware('signed')
    ->name('platform.auth.verification.verify');

Route::middleware('auth')->group(function (): void {
    Route::prefix('api/v1/public-auth')
        ->name('api.v1.public-auth.')
        ->group(function (): void {
            Route::post('/logout', LogoutPublicUserController::class)->name('logout');
        });
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/impersonation/take/{user}', [ImpersonationController::class, 'take'])
        ->name('platform.impersonation.start');
    Route::get('/impersonation/leave', [ImpersonationController::class, 'leave'])
        ->name('platform.impersonation.leave');

    Route::prefix('messages')
        ->name('platform.messaging.')
        ->group(function (): void {
            Route::get('/', MessagingInboxController::class)->name('inbox.index');
            Route::get('/{room}', MessagingInboxController::class)->name('inbox.show');

            Route::prefix('api')->group(function (): void {
                Route::get('/rooms', RoomIndexController::class)->name('rooms.index');
                Route::get('/rooms/{room}', RoomShowController::class)->name('rooms.show');
                Route::post('/rooms/{room}/messages', StoreMessageController::class)->name('rooms.messages.store');
                Route::post('/rooms/{room}/read-state', MarkRoomReadController::class)->name('rooms.read');
                Route::post('/polls/{poll}/votes', VotePollController::class)->name('polls.vote');
                Route::post('/segments/preview', SegmentPreviewController::class)->name('segments.preview');
                Route::post('/campaigns', LaunchCampaignController::class)->name('campaigns.store');
            });
        });
});

Route::get('/', HomeController::class)->name('home');
