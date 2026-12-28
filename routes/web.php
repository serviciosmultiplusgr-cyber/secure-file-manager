<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\Administrator;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\ValidSession;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->withoutMiddleware('web')->name('health');
Route::get('/sfm.css', [SessionController::class, 'css'])->withoutMiddleware('web');
Route::get('/', [SessionController::class, 'index'])->name('home');
Route::get('/login', [SessionController::class, 'index'])->name('login');
Route::post('/login', [SessionController::class, 'login'])->name('login.submit');

Route::middleware(ValidSession::class)->group(function () {
    Route::prefix('admin')->middleware(Administrator::class)->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::get('/usuarios/nuevo', [AdminController::class, 'user']);
        Route::get('/usuarios/{id}', [AdminController::class, 'user'])->whereNumber('id');
        Route::post('/usuarios', [AdminController::class, 'saveUser']);
        Route::put('/usuarios/{id}', [AdminController::class, 'saveUser'])->whereNumber('id');
        Route::get('/areas/nueva', [AdminController::class, 'area']);
        Route::get('/areas/{id}', [AdminController::class, 'area'])->whereNumber('id');
        Route::post('/areas', [AdminController::class, 'saveArea']);
        Route::put('/areas/{id}', [AdminController::class, 'saveArea'])->whereNumber('id');
    });
    Route::get('/historial', AuditController::class)->name('audit.index');
    Route::get('/archivos', [DocumentController::class, 'index']);
    Route::post('/archivos', [DocumentController::class, 'store']);
    Route::get('/archivos/{id}/descargar', [DocumentController::class, 'download'])->whereUuid('id');
    Route::delete('/archivos/{id}', [DocumentController::class, 'destroy'])->whereUuid('id');
    Route::get('/panel', [SessionController::class, 'panel'])->name('panel');
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');
});

Route::get('/documentos.css', fn () => response()->file(resource_path('css/documentos.css'), [
    'Content-Type' => 'text/css; charset=UTF-8',
]))->withoutMiddleware('web');
