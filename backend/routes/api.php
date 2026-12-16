<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\BootstrapController;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\LogController;
use App\Http\Controllers\Api\PesanController;
use App\Http\Controllers\Api\PublicPesanController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Publik (tanpa login)
Route::get('/health', fn () => response()->json(['ok' => true, 'app' => 'UNMEKA Teknik Sipil API']));
Route::get('/bootstrap', [BootstrapController::class, 'publicData']);
Route::post('/public/pesan', [PublicPesanController::class, 'store'])->middleware('throttle:15,1');

// Autentikasi Admin
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Panel Admin (wajib token Sanctum + akun berstatus Aktif)
Route::middleware(['auth:sanctum', 'active.admin'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');

    Route::get('/admin/bootstrap', [BootstrapController::class, 'adminData']);
    Route::post('/admin/upload', [UploadController::class, 'store']);

    // CRUD + Toggle Status untuk semua modul konten
    Route::get('/admin/resources/{resource}', [ResourceController::class, 'index']);
    Route::post('/admin/resources/{resource}', [ResourceController::class, 'store']);
    Route::put('/admin/resources/{resource}/{id}', [ResourceController::class, 'update']);
    Route::patch('/admin/resources/{resource}/{id}/toggle-status', [ResourceController::class, 'toggleStatus']);
    Route::delete('/admin/resources/{resource}/{id}', [ResourceController::class, 'destroy']);

    // Kotak Masuk Pesan
    Route::get('/admin/pesan', [PesanController::class, 'index']);
    Route::patch('/admin/pesan/{id}/read', [PesanController::class, 'markRead']);
    Route::post('/admin/pesan/{id}/reply', [PesanController::class, 'reply']);
    Route::delete('/admin/pesan/{id}', [PesanController::class, 'destroy']);

    // Konfigurasi halaman & website
    Route::get('/admin/configs/{key}', [ConfigController::class, 'show']);
    Route::put('/admin/configs/{key}', [ConfigController::class, 'update']);

    // Khusus Super Admin
    Route::middleware('super.admin')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index']);
        Route::post('/admin/users', [UserController::class, 'store']);
        Route::put('/admin/users/{id}', [UserController::class, 'update']);
        Route::patch('/admin/users/{id}/toggle-status', [UserController::class, 'toggleStatus']);
        Route::delete('/admin/users/{id}', [UserController::class, 'destroy']);

        Route::get('/admin/logs', [LogController::class, 'index']);
        Route::get('/admin/backup', [BackupController::class, 'download'])->middleware('throttle:6,1');
    });
});
