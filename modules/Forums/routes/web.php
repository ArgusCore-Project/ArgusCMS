<?php

use Illuminate\Support\Facades\Route;
use Modules\Forums\ForumController;

Route::get('/forums', [ForumController::class, 'index'])->name('forums.index');
Route::get('/forums/board/{board}', [ForumController::class, 'board'])->whereNumber('board')->name('forums.board');
Route::get('/forums/topic/{topic}', [ForumController::class, 'topic'])->whereNumber('topic')->name('forums.topic');

Route::middleware('auth')->group(function () {
    Route::get('/forums/board/{board}/new', [ForumController::class, 'create'])->whereNumber('board')->name('forums.create');
    Route::post('/forums/board/{board}/new', [ForumController::class, 'store'])->whereNumber('board')->middleware('throttle:writing');
    Route::post('/forums/topic/{topic}/reply', [ForumController::class, 'reply'])->whereNumber('topic')->middleware('throttle:writing')->name('forums.reply');
    Route::post('/forums/topic/{topic}/{what}', [ForumController::class, 'moderate'])->whereNumber('topic')->whereIn('what', ['pin', 'lock', 'delete'])->name('forums.moderate');
    Route::delete('/forums/post/{post}', [ForumController::class, 'removePost'])->whereNumber('post')->name('forums.post.remove');
});
