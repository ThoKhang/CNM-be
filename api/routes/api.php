<?php

use App\Http\Controllers\DiaChiController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me/addresses', [DiaChiController::class, 'index'])->name('me.addresses.index');
    Route::post('/me/addresses', [DiaChiController::class, 'store'])->name('me.addresses.store');
    Route::get('/me/addresses/{id}', [DiaChiController::class, 'show'])->name('me.addresses.show');
    Route::patch('/me/addresses/{id}', [DiaChiController::class, 'update'])->name('me.addresses.update');
    Route::delete('/me/addresses/{id}', [DiaChiController::class, 'destroy'])->name('me.addresses.destroy');
    Route::patch('/me/addresses/{id}/default', [DiaChiController::class, 'setDefault'])->name('me.addresses.default');
});
