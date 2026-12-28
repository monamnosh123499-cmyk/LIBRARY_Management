<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\User\CategoryController;
use App\Http\Controllers\Api\User\BookController;
use App\Http\Controllers\Api\User\FavoriteController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/categories/{id}/books', [CategoryController::class, 'books']);

Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{id}', [BookController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{book}/toggle', [FavoriteController::class, 'toggle']);
});

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OwnerOrderController;

// Authentication and order workflows.

Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-account', [AuthController::class, 'verifyAccount']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::patch('/orders/{order}/receive', [OrderController::class, 'receive']);
    Route::patch('/order-items/{item}/extend', [OrderController::class, 'extend']);

    Route::middleware('owner')->prefix('owner')->group(function () {
        Route::get('/orders', [OwnerOrderController::class, 'index']);
        Route::patch('/orders/{order}/ship', [OwnerOrderController::class, 'ship']);
        Route::patch('/orders/{order}/pay', [OwnerOrderController::class, 'markPaid']);
        Route::patch('/order-items/{item}/return', [OwnerOrderController::class, 'returnItem']);
    });
});
