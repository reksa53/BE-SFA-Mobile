<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ManagerAuth;
use App\Http\Controllers\Api\CustomerController;

Route::post('/register', [ManagerAuth::class, 'register']);
Route::post('/login', [ManagerAuth::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ManagerAuth::class, 'logout']);

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    Route::middleware('role:manager')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::post('/customers/{customer}', [CustomerController::class, 'update']); // POST karena multipart
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);
    });
});
