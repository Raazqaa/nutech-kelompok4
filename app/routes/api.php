<?php

use App\Http\Controllers\Api\AuctionController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

$auctionRoute = '/auctions/{auction}';

Route::middleware('throttle:api')->group(function () use ($auctionRoute): void {
    Route::middleware('throttle:api-auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::get('/auctions', [AuctionController::class, 'index']);
    Route::get($auctionRoute, [AuctionController::class, 'show'])->whereNumber('auction');

    Route::middleware('jwt')->group(function () use ($auctionRoute): void {
        Route::get('/me', [AuthController::class, 'me']);

        Route::middleware('role:seller')->group(function () use ($auctionRoute): void {
            Route::post('/auctions', [AuctionController::class, 'store']);
            Route::put($auctionRoute, [AuctionController::class, 'update'])->whereNumber('auction');
            Route::delete($auctionRoute, [AuctionController::class, 'destroy'])->whereNumber('auction');
        });

        Route::post($auctionRoute.'/bids', [AuctionController::class, 'bid'])
            ->middleware('role:buyer')
            ->whereNumber('auction');
    });
});
