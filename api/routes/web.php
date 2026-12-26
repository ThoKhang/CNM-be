<?php

use App\Http\Controllers\OAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'health' => '/api/v1/health',
]));

Route::prefix('oauth/{provider}')->whereIn('provider', ['google', 'facebook'])
    ->controller(OAuthController::class)->name('oauth.')->group(function () {
        Route::get('/redirect', 'redirect')->name('redirect');
        Route::get('/callback', 'callback')->name('callback');
    });

if (app()->environment('local')) {
    Route::view('/api/documentation', 'swagger');
    Route::get('/api/documentation/openapi.yaml', fn () => response()->file(
        resource_path('openapi.yaml'),
        ['Content-Type' => 'application/yaml'],
    ))->name('swagger.spec');
}
