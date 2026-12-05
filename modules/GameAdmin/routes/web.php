<?php

use Illuminate\Support\Facades\Route;
use Modules\GameAdmin\CharacterToolController;

Route::post('/account/character/{realm}/{name}/{tool}', CharacterToolController::class)
    ->whereNumber('realm')->whereIn('tool', ['unstuck', 'revive'])->middleware(['auth', 'throttle:writing'])->name('game-admin.tool');
