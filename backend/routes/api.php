<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\AuctionController;
use App\Http\Controllers\Api\BidController;

Route::post('/register',[AuthController::class,'register']);

Route::post('/login',[AuthController::class,'login']);

Route::middleware('auth:sanctum')->group(function(){

    Route::get('/me',[AuthController::class,'me']);

    Route::post('/logout',[AuthController::class,'logout']);

    Route::apiResource(
        'auctions',
        AuctionController::class
    );
Route::post(

'/auctions/{auction}/bid',

[BidController::class,'store']

);
});