<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ManagerAuth;

Route::post('/register', [ManagerAuth::class, 'register']);
Route::post('/login', [ManagerAuth::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [ManagerAuth::class, 'logout']);

    Route::get('/me', function (Request $request) {
        return $request->user();
    });
});
