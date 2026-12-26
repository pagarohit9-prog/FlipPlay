<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// PUBLIC: registrasi dan login tidak membutuhkan token.
Route::prefix('auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// PUBLIC: katalog media boleh dilihat siapa saja.
Route::apiResource('media', MediaController::class)->only(['index', 'show']);

// PROTECTED: semua route di dalam group ini harus memiliki JWT yang valid.
Route::middleware('auth:api')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    // Pengguna biasa hanya dapat melihat/mengelola profil dan koleksinya sendiri.
    // Creator dapat melihat daftar pengguna dan mengelola koleksi pengguna lain.
    Route::middleware('role:creator')->get('users', [UserController::class, 'index']);
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::get('users/{user}/collection', [CollectionController::class, 'index']);
    Route::post('users/{user}/collection', [CollectionController::class, 'store']);
    Route::delete('users/{user}/collection/{media}', [CollectionController::class, 'destroy']);

    // CREATOR STUDIO: seluruh operasi CRUD konten hanya untuk role creator.
    Route::prefix('creator')->middleware('role:creator')->group(function (): void {
        Route::apiResource('media', MediaController::class);
    });
});
