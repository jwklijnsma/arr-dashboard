<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OidcController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstanceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{lang}', LanguageController::class)->name('lang');

Route::middleware('guest')->group(function () {
    Route::get('/setup', [LoginController::class, 'setup'])->name('setup');
    Route::post('/setup', [LoginController::class, 'storeSetup'])->name('setup.store');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/auth/login', [OidcController::class, 'redirect'])->name('oidc.redirect');
    Route::get('/auth/callback', [OidcController::class, 'callback'])->middleware('throttle:20,1')->name('oidc.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/queue', [MediaController::class, 'queue'])->name('queue');
    Route::delete('/queue/{instance}/{id}', [MediaController::class, 'removeFromQueue'])->whereNumber('id')->name('queue.remove');
    Route::get('/calendar', [MediaController::class, 'calendar'])->name('calendar');
    Route::get('/history', [MediaController::class, 'history'])->name('history');
    Route::get('/library', [MediaController::class, 'library'])->name('library');
    Route::get('/search', [MediaController::class, 'search'])->name('search');
    Route::post('/search/{instance}/grab', [MediaController::class, 'grab'])->name('search.grab');
    Route::get('/playing', [MediaController::class, 'playing'])->name('playing');

    Route::match(['post', 'put'], '/instances/test', [InstanceController::class, 'test'])->name('instances.test');
    Route::resource('instances', InstanceController::class)->except('show');
});
