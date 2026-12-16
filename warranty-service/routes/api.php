<?php

use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

Route::middleware('service.key')->group(function () {
    Route::get('/devices', [WarrantyController::class, 'index']);
    Route::post('/devices', [WarrantyController::class, 'store']);
    Route::put('/devices/{serial}', [WarrantyController::class, 'update']);
    Route::get('/warranty/{serial}', [WarrantyController::class, 'show']);
    Route::post('/warranty/{serial}/repairs', [WarrantyController::class, 'recordRepair']);
});
