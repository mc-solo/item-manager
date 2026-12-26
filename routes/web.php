<?php

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Device\DeviceController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\UpdateLogController;

Route::redirect('/', '/login')->name('home');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});


Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');

    Route::get('updates', [UpdateLogController::class, 'index'])->name('updates.index');

    // Attendance: own clock in/out only, gated by the
    // use_attendance permission toggle.
    Route::middleware('can:use-attendance')->group(function () {
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        Route::post('attendance/lunch-out', [AttendanceController::class, 'lunchOut'])->name('attendance.lunch-out');
        Route::post('attendance/lunch-in', [AttendanceController::class, 'lunchIn'])->name('attendance.lunch-in');
    });

    // Devices routes moved to device.php
});

require __DIR__ . '/auth.php';
require __DIR__ . '/device.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/inventory.php';
