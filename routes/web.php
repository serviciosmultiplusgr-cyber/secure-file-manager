<?php

use App\Http\Controllers\SessionController;
use App\Http\Middleware\ValidSession;
use Illuminate\Support\Facades\Route;

Route::get('/sfm.css', [SessionController::class, 'css'])->withoutMiddleware('web');
Route::get('/', [SessionController::class, 'index'])->name('home');
Route::get('/login', [SessionController::class, 'index'])->name('login');
Route::post('/login', [SessionController::class, 'login'])->name('login.submit');

Route::middleware(ValidSession::class)->group(function () {
    Route::get('/panel', [SessionController::class, 'panel'])->name('panel');
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');
});
