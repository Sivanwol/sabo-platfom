<?php

use App\Http\Controllers\Api\V1\Messaging\LaunchCampaignController;
use App\Http\Controllers\Api\V1\Messaging\MarkRoomReadController;
use App\Http\Controllers\Api\V1\Messaging\RoomIndexController;
use App\Http\Controllers\Api\V1\Messaging\RoomShowController;
use App\Http\Controllers\Api\V1\Messaging\SegmentPreviewController;
use App\Http\Controllers\Api\V1\Messaging\StoreMessageController;
use App\Http\Controllers\Api\V1\Messaging\VotePollController;
use App\Http\Controllers\Api\V1\PingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function (): void {
        Route::get('/ping', PingController::class)->name('ping');

        Route::middleware('auth:api')
            ->prefix('messaging')
            ->name('messaging.')
            ->group(function (): void {
                Route::get('/rooms', RoomIndexController::class)->name('rooms.index');
                Route::get('/rooms/{room}', RoomShowController::class)->name('rooms.show');
                Route::post('/rooms/{room}/messages', StoreMessageController::class)->name('rooms.messages.store');
                Route::post('/rooms/{room}/read-state', MarkRoomReadController::class)->name('rooms.read');
                Route::post('/polls/{poll}/votes', VotePollController::class)->name('polls.vote');
                Route::post('/segments/preview', SegmentPreviewController::class)->name('segments.preview');
                Route::post('/campaigns', LaunchCampaignController::class)->name('campaigns.store');
            });
    });
