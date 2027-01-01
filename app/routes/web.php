<?php

use App\Http\Controllers\AuctionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use Illuminate\Support\Facades\Route;

$auctionRoute = '/auctions/{auction}';

// Operational endpoints for Docker, Jenkins CD, and Prometheus
Route::get('/health', HealthController::class)->name('health');
Route::get('/metrics', MetricsController::class)->name('metrics');

// Public marketplace listing
Route::get('/', [AuctionController::class, 'index'])->name('auctions.index');

// Authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Seller auction management (CRUD)
Route::middleware(['auth', 'role:seller'])->group(function () use ($auctionRoute): void {
    Route::get('/seller/auctions', [AuctionController::class, 'mine'])->name('auctions.mine');
    Route::get('/auctions/create', [AuctionController::class, 'create'])->name('auctions.create');
    Route::post('/auctions', [AuctionController::class, 'store'])->name('auctions.store');
    Route::get('/auctions/{auction}/edit', [AuctionController::class, 'edit'])->name('auctions.edit');
    Route::put($auctionRoute, [AuctionController::class, 'update'])->name('auctions.update');
    Route::delete($auctionRoute, [AuctionController::class, 'destroy'])->name('auctions.destroy');
});

// Public auction detail (must be declared after /auctions/create)
Route::get($auctionRoute, [AuctionController::class, 'show'])
    ->whereNumber('auction')
    ->name('auctions.show');

// Buyer bidding
Route::post('/auctions/{auction}/bids', [BidController::class, 'store'])
    ->middleware(['auth', 'role:buyer'])
    ->whereNumber('auction')
    ->name('bids.store');
