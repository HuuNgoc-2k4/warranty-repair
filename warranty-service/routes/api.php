<?php

use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

Route::middleware('service.key')->group(function () {
    Route::get('/devices', [WarrantyController::class, 'index']);
    Route::post('/devices', [WarrantyController::class, 'store']);
    Route::get('/devices/{serial}/image', [WarrantyController::class, 'image']);
    Route::put('/devices/{serial}', [WarrantyController::class, 'update']);
    Route::delete('/devices/{serial}', [WarrantyController::class, 'destroy']);
    Route::get('/warranty/{serial}', [WarrantyController::class, 'show']);
    Route::post('/warranty/{serial}/repairs', [WarrantyController::class, 'recordRepair']);
});
