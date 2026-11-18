<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ManagerAuth;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\OrderController;


// Route::post('/register', [ManagerAuth::class, 'register']);
Route::post('/login', [ManagerAuth::class, 'login']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/product-filters', [ProductController::class, 'filters']);
Route::get('/products/{id}', [ProductController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ManagerAuth::class, 'logout']);

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);

        Route::middleware('role:manager')->group(function () {
        Route::get('/sales', [SalesController::class, 'index']);
        Route::post('/sales', [SalesController::class, 'store']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::post('/customers/{customer}', [CustomerController::class, 'update']); // POST karena multipart
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::post('/products/{product}', [ProductController::class, 'update']); // POST karena multipart
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/batches', [ProductController::class, 'addBatch']);
        Route::post('/orders/{order}/accept', [OrderController::class, 'accept']);
        Route::post('/orders/{order}/reject', [OrderController::class, 'reject']);
    });

    Route::middleware('role:sales')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy']);
    });
});
