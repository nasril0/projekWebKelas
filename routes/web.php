<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('home'))->name('home');
Route::get('/tentang', fn () => view('tentang'))->name('tentang');

Route::get('/login', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('auth.login');
})->name('login');

Route::get('/register', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('auth.register');
})->name('register');

Route::get('/dashboard', fn () => view('dashboard'))
    ->middleware('jwt.auth')
    ->name('dashboard');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('jwt.auth')
    ->name('logout');
