<?php

use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Lien de suivi sans inscription (section 4.4) — limité contre l'énumération des jetons.
Route::get('/suivi/{token}', TrackingController::class)
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->middleware('throttle:60,1')
    ->name('suivi');
