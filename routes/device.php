<?php

use App\Http\Controllers\Device\DeviceController;
use App\Http\Controllers\QuickOrderController;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // redirect to devices index
    Route::redirect('devices', 'devices/index');


    Route::get('devices/index', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('devices/show/{device}', [DeviceController::class, 'show'])->name('device.show');
    Route::get('devices/print/{device}', [DeviceController::class, 'print'])->name('device.print');
    Route::get('devices/edit/{device}', [DeviceController::class, 'edit'])->name('device.edit');
    Route::post('devices/store', [DeviceController::class, 'store'])->name('device.store');
    Route::put('devices/update/{device}', [DeviceController::class, 'update'])->name('device.update');
    Route::delete('devices/delete/{device}', [DeviceController::class, 'destroy'])->name('device.destroy');
    Route::post('devices/{device}/complete', [DeviceController::class, 'markAsCompleted'])->name('device.complete');
    Route::post('devices/{device}/status', [DeviceController::class, 'updateStatus'])->name('device.status');
    Route::post('devices/{device}/payments', [DeviceController::class, 'storePayment'])->name('device.payments.store');
    Route::get('devices/create', [DeviceController::class, 'create'])->name('device.create');
    Route::get('devices/search', [DeviceController::class, 'search'])->name('devices.ajax-search');
    Route::post('devices/bulk', [DeviceController::class, 'bulk'])->name('devices.bulk');
    Route::get('devices/export', [DeviceController::class, 'export'])->name('devices.export');

    // quick orders: small on-the-spot jobs, no full order needed
    Route::get('quick-orders', [QuickOrderController::class, 'index'])->name('quick-orders.index');
    Route::post('quick-orders', [QuickOrderController::class, 'store'])->name('quick-orders.store');
    Route::delete('quick-orders/{quickOrder}', [QuickOrderController::class, 'destroy'])->name('quick-orders.destroy');

});
