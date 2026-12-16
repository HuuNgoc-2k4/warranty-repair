<?php

use App\Enums\UserRole;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Trang công khai cho khách: không cần đăng nhập, giới hạn tần suất để không dò được số điện thoại
Route::get('/track', [TrackingController::class, 'form'])->name('track');
Route::post('/track', [TrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('track.lookup');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{id}', [TicketController::class, 'show'])->whereNumber('id')->name('tickets.show');

    Route::middleware('can:'.UserRole::ABILITY_CREATE_TICKET)->group(function () {
        Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    });
    Route::post('/tickets/reconcile', [TicketController::class, 'reconcile'])
        ->middleware('can:'.UserRole::ABILITY_RECONCILE)->name('tickets.reconcile');
    Route::post('/tickets/{id}/status', [TicketController::class, 'changeStatus'])
        ->middleware('can:'.UserRole::ABILITY_CHANGE_STATUS)->whereNumber('id')->name('tickets.status');
    Route::post('/tickets/{id}/assign', [TicketController::class, 'assign'])
        ->middleware('can:'.UserRole::ABILITY_ASSIGN_TECHNICIAN)->whereNumber('id')->name('tickets.assign');
    Route::post('/tickets/{id}/quote', [TicketController::class, 'quote'])
        ->middleware('can:'.UserRole::ABILITY_QUOTE)->whereNumber('id')->name('tickets.quote');
    Route::post('/tickets/{id}/cancel', [TicketController::class, 'cancel'])
        ->middleware('can:'.UserRole::ABILITY_CANCEL_TICKET)->whereNumber('id')->name('tickets.cancel');
    Route::get('/devices/{serial}/image', [DeviceController::class, 'image'])->name('devices.image');

    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::middleware('can:'.UserRole::ABILITY_MANAGE_DEVICE)->group(function () {
        Route::put('/devices/{serial}', [DeviceController::class, 'update'])->name('devices.update');
        Route::delete('/devices/{serial}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });
    Route::post('/devices', [DeviceController::class, 'store'])
        ->middleware('can:'.UserRole::ABILITY_REGISTER_DEVICE)->name('devices.store');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/{id}/movements', [InventoryController::class, 'movements'])->whereNumber('id')->name('inventory.movements');
    Route::get('/inventory/{id}/image', [InventoryController::class, 'image'])->whereNumber('id')->name('inventory.image');
    Route::middleware('can:'.UserRole::ABILITY_MANAGE_INVENTORY)->group(function () {
        Route::post('/inventory/{id}/stock-in', [InventoryController::class, 'stockIn'])->whereNumber('id')->name('inventory.stock-in');
        Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('/inventory/{id}/edit', [InventoryController::class, 'edit'])->whereNumber('id')->name('inventory.edit');
        Route::put('/inventory/{id}', [InventoryController::class, 'update'])->whereNumber('id')->name('inventory.update');
        Route::delete('/inventory/{id}', [InventoryController::class, 'destroy'])->whereNumber('id')->name('inventory.destroy');
    });
});
