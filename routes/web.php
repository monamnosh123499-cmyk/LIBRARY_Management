<?php

use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\AdminSessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;

Route::get('/admin/login', [AdminSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post('/admin/login', [AdminSessionController::class, 'store'])->middleware('guest')->name('admin.login.store');

Route::get('/', fn () => redirect()->route('admin.categories.index'));

Route::middleware(['auth', 'owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('books', BookController::class)->except(['show']);
    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('orders/{order}/pay', [AdminOrderController::class, 'markPaid'])->name('orders.pay');



Route::get('notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
});

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'], true)) Session::put('locale', $locale);
    return back();
})->name('locale.switch');
