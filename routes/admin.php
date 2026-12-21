<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AttendanceEventController;
use App\Http\Controllers\Admin\AttendanceLocationController;
use App\Http\Controllers\Admin\AttendanceScheduleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Admin only. The can:manage-users gate is the server check, so a
// technician hitting these URLs directly gets a 403. A user granted
// manage_users without the admin role can use them too.
Route::middleware(['auth', 'can:manage-users'])->group(function () {
    Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.role');
    Route::put('admin/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('admin.users.reset-password');
    Route::delete('admin/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
});

// Permission toggles only. Separate gate from manage-users, so a
// user who can create users cannot hand out permissions unless
// they also hold manage_permissions. The controller authorizes
// again, so a direct request without the permission gets a 403.
Route::middleware(['auth', 'can:manage-permissions'])->group(function () {
    Route::put('admin/users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('admin.users.permissions');
    Route::put('admin/users/{user}/permissions/reset', [UserController::class, 'resetPermissions'])->name('admin.users.permissions.reset');
});

// Attendance report and export. The view-all-attendance gate is
// the server check, so an employee hitting these URLs directly
// gets a 403.
Route::middleware(['auth', 'can:view-all-attendance'])->group(function () {
    Route::get('admin/attendance', [AttendanceController::class, 'index'])->name('admin.attendance.index');
    Route::get('admin/attendance/export', [AttendanceController::class, 'export'])->name('admin.attendance.export');
    Route::get('admin/attendance/events', [AttendanceEventController::class, 'index'])->name('admin.attendance.events.index');
});

// Managing locations and correcting records needs the separate
// manage-attendance toggle, not only report access.
Route::middleware(['auth', 'can:manage-attendance'])->group(function () {
    Route::get('admin/attendance/locations', [AttendanceLocationController::class, 'index'])->name('admin.attendance.locations.index');
    Route::post('admin/attendance/locations', [AttendanceLocationController::class, 'store'])->name('admin.attendance.locations.store');
    Route::put('admin/attendance/locations/{location}', [AttendanceLocationController::class, 'update'])->name('admin.attendance.locations.update');
    Route::patch('admin/attendance/locations/{location}/toggle', [AttendanceLocationController::class, 'toggle'])->name('admin.attendance.locations.toggle');
    Route::put('admin/attendance/records/{record}/correction', [AttendanceController::class, 'correct'])->name('admin.attendance.records.correct');
    Route::get('admin/attendance/schedule', [AttendanceScheduleController::class, 'index'])->name('admin.attendance.schedule.index');
    Route::put('admin/attendance/schedule', [AttendanceScheduleController::class, 'update'])->name('admin.attendance.schedule.update');
});
