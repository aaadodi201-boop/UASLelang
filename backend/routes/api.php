<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuctionController;
use App\Http\Controllers\Api\BidController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Public - list all auctions (dashboard accessible without login)
Route::get('/auctions',      [AuctionController::class, 'index']);
Route::get('/auctions/{auction}', [AuctionController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // Broadcasting auth for private channels using Sanctum Bearer token
    Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
        return \Illuminate\Support\Facades\Broadcast::auth($request);
    });

    Route::get('/me',     [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/my-auctions', [AuctionController::class, 'myAuctions']);
    Route::get('/my-bids',     [AuctionController::class, 'myBids']);

    Route::post('/auctions',                [AuctionController::class, 'store']);
    Route::put('/auctions/{auction}',       [AuctionController::class, 'update']);
    Route::post('/auctions/{auction}',      [AuctionController::class, 'update']); // supports multipart _method=PUT
    Route::delete('/auctions/{auction}',    [AuctionController::class, 'destroy']);

    Route::post('/auctions/{auction}/bid', [BidController::class, 'store']);
});
