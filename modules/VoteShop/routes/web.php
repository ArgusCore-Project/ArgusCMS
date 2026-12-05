<?php

use Illuminate\Support\Facades\Route;
use Modules\VoteShop\ShopController;
use Modules\VoteShop\VoteController;

Route::get('/vote', [VoteController::class, 'index'])->name('vote.index');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');

Route::middleware('auth')->group(function () {
    Route::post('/vote/{site}', [VoteController::class, 'vote'])->whereNumber('site')->name('vote.go');
    Route::post('/shop/{item}', [ShopController::class, 'buy'])->whereNumber('item')->middleware('throttle:writing')->name('shop.buy');
});
