<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\GestionnaireController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\PasswordResetRequestController;

Route::post('/login',    [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/password-reset-request', [PasswordResetRequestController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {


    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);


    Route::middleware('role:admin')->group(function () {


        Route::post('/categories',              [CategoryController::class, 'store']);
        Route::put('/categories/{category}',    [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);


        Route::post('/products',                [ProductController::class, 'store']);
        Route::post('/products/{product}',      [ProductController::class, 'update']);
        Route::put('/products/{product}',       [ProductController::class, 'update']);
        Route::delete('/products/{product}',    [ProductController::class, 'destroy']);

        Route::get('/audit-logs', [AuditLogController::class, 'index']);

                Route::get('/users',                        [UserController::class, 'index']);
        Route::post('/users',                       [UserController::class, 'store']);
        Route::post('/users/{user}',                [UserController::class, 'update']);
        Route::put('/users/{user}',                 [UserController::class, 'update']);
        Route::delete('/users/{user}',              [UserController::class, 'destroy']);
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
 
        Route::get('/password-reset-requests',       [PasswordResetRequestController::class, 'index']);
        Route::get('/password-reset-requests/count', [PasswordResetRequestController::class, 'count']);
    });


    Route::middleware('role:admin,gestionnaire')->group(function () {

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/products',   [ProductController::class, 'index']);
    });


    Route::middleware('role:gestionnaire,admin')->prefix('gestionnaire')->group(function () {

        Route::get('/stats', [GestionnaireController::class, 'stats']);

        Route::patch('/products/{product}/quantity', [GestionnaireController::class, 'updateQuantity']);
    });
});