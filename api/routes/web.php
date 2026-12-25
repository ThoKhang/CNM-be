<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'health' => '/api/v1/health',
]));

if (app()->environment('local')) {
    Route::view('/api/documentation', 'swagger');
    Route::get('/api/documentation/openapi.yaml', fn () => response()->file(
        resource_path('openapi.yaml'),
        ['Content-Type' => 'application/yaml'],
    ))->name('swagger.spec');
}
