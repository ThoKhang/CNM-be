<?php

use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureCartCustomer;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::prefix('cart')->name('cart.')->middleware(['auth:sanctum', EnsureCartCustomer::class])->group(function () {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::post('/items', [CartController::class, 'store'])->name('items.store');
    Route::patch('/items/{id}', [CartController::class, 'update'])->where('id', '[1-9][0-9]{0,19}')->name('items.update');
    Route::delete('/items/{id}', [CartController::class, 'destroy'])->where('id', '[1-9][0-9]{0,19}')->name('items.destroy');
    Route::patch('/items/{id}/selection', [CartController::class, 'updateItemSelection'])->where('id', '[1-9][0-9]{0,19}')->name('items.selection');
    Route::patch('/selection', [CartController::class, 'updateSelection'])->name('selection');
    Route::delete('/items', [CartController::class, 'clear'])->name('clear');
    Route::get('/summary', [CartController::class, 'summary'])->name('summary');
    Route::post('/validate', [CartController::class, 'validateCheckout'])->name('validate');
});
