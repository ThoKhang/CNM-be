<?php

use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\RequireProductAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::controller(ProductController::class)
    ->prefix('products/{slug}')
    ->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->group(function () {
        Route::get('/', 'show');
        Route::get('/related', 'related');
    });

Route::middleware(['auth:sanctum', RequireProductAdmin::class])
    ->prefix('admin/products')->name('admin.products.')
    ->controller(AdminProductController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::patch('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });
