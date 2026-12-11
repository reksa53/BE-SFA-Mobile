<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ManagerAuth;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\VisitController;   // BARU (langkah 1)
use App\Http\Controllers\Api\OrderController;


// Route::post('/register', [ManagerAuth::class, 'register']);
Route::post('/login', [ManagerAuth::class, 'login']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/product-filters', [ProductController::class, 'filters']);
Route::get('/products/{id}', [ProductController::class, 'show']);


Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ManagerAuth::class, 'logout']);

    // Ganti / hapus foto profil sendiri (manager maupun sales)
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);

    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    // BARU (langkah 2): route untuk Sales
    Route::get('/my-visits', [VisitController::class, 'mine']);
    Route::patch('/visits/{visit}/report', [VisitController::class, 'report']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::get('/customers/{id}/visits', [VisitController::class, 'indexByCustomer']);

    Route::middleware('role:manager')->group(function () {
        Route::get('/sales', [SalesController::class, 'index']);
        Route::post('/sales', [SalesController::class, 'store']);
        Route::post('/sales/{sales}/photo', [SalesController::class, 'updatePhoto']); // POST karena multipart
        Route::delete('/sales/{sales}', [SalesController::class, 'destroy']);

        // BARU (langkah 3): route untuk Manager
        Route::get('/sales/{sales}/visits', [VisitController::class, 'indexBySales']);
        Route::post('/visits', [VisitController::class, 'store']);
        Route::put('/visits/{visit}', [VisitController::class, 'update']);
        Route::delete('/visits/{visit}', [VisitController::class, 'destroy']);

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
        Route::put('/orders/{order}', [OrderController::class, 'update']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy']);
    });
});
