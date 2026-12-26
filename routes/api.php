<?php

use App\Http\Controllers\Api\V1\AdminAttendanceController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\QuickOrderController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

// API v1. All endpoints live under /api/v1. There are no unversioned
// /api/* routes: breaking changes go to v2, v1 stays stable.
Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/technicians', [DeviceController::class, 'technicians']);
        Route::get('/users', [UserController::class, 'index']);
        Route::put('/users/{user}/role', [UserController::class, 'updateRole']);
        Route::put('/users/{user}/permissions', [UserController::class, 'updatePermissions']);
        Route::put('/users/{user}/permissions/reset', [UserController::class, 'resetPermissions']);
        Route::get('/devices', [DeviceController::class, 'index']);
        Route::post('/devices', [DeviceController::class, 'store']);
        Route::get('/devices/{device}', [DeviceController::class, 'show']);
        Route::put('/devices/{device}', [DeviceController::class, 'update']);
        Route::patch('/devices/{device}/status', [DeviceController::class, 'updateStatus']);
        Route::post('/devices/{device}/assign', [DeviceController::class, 'assign']);
        Route::post('/devices/{device}/complete', [DeviceController::class, 'complete']);
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);
        Route::get('/quick-orders', [QuickOrderController::class, 'index']);
        Route::post('/quick-orders', [QuickOrderController::class, 'store']);
        Route::delete('/quick-orders/{quickOrder}', [QuickOrderController::class, 'destroy']);

        // Inventory: custody log for customer items received at the shop.
        // Reads need view_inventory, writes need manage_inventory, and
        // delete is admin role only, same as the web.
        Route::get('/inventory', [InventoryController::class, 'index']);
        Route::post('/inventory', [InventoryController::class, 'store']);
        Route::get('/inventory/{inventoryItem}', [InventoryController::class, 'show']);
        Route::match(['put', 'patch'], '/inventory/{inventoryItem}', [InventoryController::class, 'update']);
        Route::post('/inventory/{inventoryItem}/return', [InventoryController::class, 'markReturned']);
        Route::post('/inventory/{inventoryItem}/reopen', [InventoryController::class, 'reopen']);
        Route::delete('/inventory/{inventoryItem}', [InventoryController::class, 'destroy']);

        // Attendance: own clock in/out and lunch out/in (use_attendance), the admin
        // report and events (view_all_attendance), and locations,
        // schedule and corrections (manage_attendance for writes).
        // CSV export stays web-only.
        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn']);
        Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut']);
        Route::post('/attendance/lunch-out', [AttendanceController::class, 'lunchOut']);
        Route::post('/attendance/lunch-in', [AttendanceController::class, 'lunchIn']);
        Route::get('/admin/attendance', [AdminAttendanceController::class, 'index']);
        Route::get('/admin/attendance/events', [AdminAttendanceController::class, 'events']);
        Route::get('/admin/attendance/locations', [AdminAttendanceController::class, 'locations']);
        Route::post('/admin/attendance/locations', [AdminAttendanceController::class, 'storeLocation']);
        Route::match(['put', 'patch'], '/admin/attendance/locations/{location}', [AdminAttendanceController::class, 'updateLocation']);
        Route::get('/admin/attendance/schedule', [AdminAttendanceController::class, 'schedule']);
        Route::put('/admin/attendance/schedule', [AdminAttendanceController::class, 'updateSchedule']);
        Route::match(['put', 'post'], '/admin/attendance/records/{record}/correction', [AdminAttendanceController::class, 'correct']);
    });
});
