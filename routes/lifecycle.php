<?php

use App\Http\Controllers\EmailTrackingController;
use Illuminate\Support\Facades\Route;

// Add to the bottom of routes/web.php:   require __DIR__ . '/lifecycle.php';
// These must be PUBLIC (no auth middleware).

Route::get('/e/o/{token}.gif', [EmailTrackingController::class, 'open'])
    ->where('token', '[A-Za-z0-9]{40}');

Route::get('/e/c/{token}', [EmailTrackingController::class, 'click'])
    ->where('token', '[A-Za-z0-9]{40}');

// Signed URL: cannot be forged. POST is used by mail clients' one-click unsubscribe,
// so exclude 'e/unsubscribe/*' from CSRF verification (see README).
Route::match(['get', 'post'], '/e/unsubscribe/{user}', [EmailTrackingController::class, 'unsubscribe'])
    ->whereNumber('user')
    ->middleware('signed')
    ->name('email.unsubscribe');
