<?php

use App\Http\Controllers\PartController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['service.key', 'simulate'])->group(function () {
    Route::get('/parts', [PartController::class, 'index']);
    Route::post('/parts', [PartController::class, 'store']);
    Route::get('/parts/{id}', [PartController::class, 'show'])->whereNumber('id');
    Route::get('/parts/{id}/movements', [PartController::class, 'movements'])->whereNumber('id');
    Route::get('/parts/{id}/image', [PartController::class, 'image'])->whereNumber('id');
    Route::put('/parts/{id}', [PartController::class, 'update'])->whereNumber('id');
    Route::post('/parts/{id}/stock-in', [PartController::class, 'stockIn'])->whereNumber('id');
    Route::delete('/parts/{id}', [PartController::class, 'destroy'])->whereNumber('id');
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::get('/reservations/{ref}', [ReservationController::class, 'show']);
    Route::post('/reservations/{ref}/release', [ReservationController::class, 'release']);
    Route::post('/reservations/{ref}/consume', [ReservationController::class, 'consume']);
});
