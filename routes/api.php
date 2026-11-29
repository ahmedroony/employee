<?php

use App\Http\Controllers\Api\Shifts;
use App\Http\Controllers\Api\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

// Public auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Authenticated user introspection
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Protected: shift management  admin only
Route::middleware('auth:sanctum', 'adminAuth:admin')->group(function () {
    Route::get('/shifts', [Shifts::class, 'index']);
    Route::post('/shifts', [Shifts::class, 'store']);
    Route::put('/shifts/{shift}', [Shifts::class, 'update']);
    Route::delete('/shifts/{shift}', [Shifts::class, 'destroy']);
});

// Protected: user management  admin only
Route::middleware('auth:sanctum', 'adminAuth:admin')->group(function () {
    Route::get('/users', [Users::class, 'index']);
    Route::post('/users', [Users::class, 'store']);
    Route::put('/users/{user}', [Users::class, 'update']);
    Route::delete('/users/{user}', [Users::class, 'destroy']);
});
