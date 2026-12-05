<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ThemeAssetController;
use Illuminate\Support\Facades\Route;

// Files of themes and modules
Route::get('/theme/{theme}/{path}', [ThemeAssetController::class, 'theme'])->where('path', '.*')->name('theme.asset');
Route::get('/module/{module}/assets/{path}', [ThemeAssetController::class, 'module'])->where('path', '.*')->name('module.asset');

// Uploaded pictures, when the web server has no public/storage link for them
Route::get('/storage/{path}', [ThemeAssetController::class, 'upload'])->where('path', '.*')->name('upload');

// The setup wizard (gone once it has finished: RequireInstall)
Route::get('/install', [InstallController::class, 'show'])->name('install');
Route::post('/install/{step}', [InstallController::class, 'save'])->where('step', '[a-z]+')->name('install.save');
Route::get('/install/back/{step}', [InstallController::class, 'back'])->where('step', '[a-z]+')->name('install.back');

// For search engines (App\Support\Seo)
Route::get('/robots.txt', [SeoController::class, 'robots'])->middleware('throttle:reading')->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->middleware('throttle:reading')->name('sitemap');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/language/{locale}', [HomeController::class, 'locale'])->name('locale');
Route::get('/page/{page}', [HomeController::class, 'page'])->name('page');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{post}', [NewsController::class, 'show'])->name('news.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:sign-in');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:sign-in');
    Route::get('/register/confirm/{token}', [AuthController::class, 'confirm'])->where('token', '[A-Za-z0-9]{40,80}')->middleware('throttle:sign-in')->name('register.confirm');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:sign-in')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:sign-in')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/account/password', [AccountController::class, 'password'])->name('account.password');
    Route::post('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:sign-in');
    Route::post('/news/{post}/comments', [NewsController::class, 'comment'])->middleware('throttle:writing')->name('news.comment');
    Route::delete('/comments/{comment}', [NewsController::class, 'removeComment'])->name('comments.remove');
});
