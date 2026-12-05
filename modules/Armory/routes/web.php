<?php

use Illuminate\Support\Facades\Route;
use Modules\Armory\ArmoryController;

// Every page here asks the game server's database: one address asks only so often (throttle "reading", 120 a minute)
Route::middleware('throttle:reading')->group(function () {
    Route::get('/armory', [ArmoryController::class, 'index'])->name('armory.index');
    Route::get('/armory/{realm}/online', [ArmoryController::class, 'online'])->whereNumber('realm')->name('armory.online');
    Route::get('/armory/{realm}/guild/{id}', [ArmoryController::class, 'guild'])->whereNumber(['realm', 'id'])->name('armory.guild');
    Route::get('/armory/{realm}/{name}', [ArmoryController::class, 'character'])->whereNumber('realm')->where('name', '[^/]{1,24}')->name('armory.character');
});
