<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminDashboardController;

Route::get('/', function () {
    return view('welcome');
});

// Admin Panel Routes
Route::prefix('admin')->group(function () {
    // Guest Routes
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login']);

    // Authenticated Admin Routes
    Route::middleware('admin.web')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
        
        // Dashboard Overview
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        // Classes CRUD
        Route::get('/classes', [AdminDashboardController::class, 'classes'])->name('admin.classes');
        Route::post('/classes', [AdminDashboardController::class, 'storeClass'])->name('admin.classes.store');
        Route::delete('/classes/{id}', [AdminDashboardController::class, 'deleteClass'])->name('admin.classes.delete');

        // Teachers CRUD
        Route::get('/teachers', [AdminDashboardController::class, 'teachers'])->name('admin.teachers');
        Route::post('/teachers', [AdminDashboardController::class, 'storeTeacher'])->name('admin.teachers.store');
        Route::post('/teachers/{id}/toggle-plh', [AdminDashboardController::class, 'togglePlh'])->name('admin.teachers.toggle-plh');
        Route::delete('/teachers/{id}', [AdminDashboardController::class, 'deleteTeacher'])->name('admin.teachers.delete');

        // Students CRUD
        Route::get('/students', [AdminDashboardController::class, 'students'])->name('admin.students');
        Route::post('/students', [AdminDashboardController::class, 'storeStudent'])->name('admin.students.store');
        Route::delete('/students/{id}', [AdminDashboardController::class, 'deleteStudent'])->name('admin.students.delete');

        // Settings & Holidays
        Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('admin.settings');
        Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('admin.settings.update');
        Route::post('/settings/holidays', [AdminDashboardController::class, 'storeHoliday'])->name('admin.settings.holidays.store');
        Route::delete('/settings/holidays/{id}', [AdminDashboardController::class, 'deleteHoliday'])->name('admin.settings.holidays.delete');
    });
});

Route::get('/run-update-location-testing', function () {
    try {
        \App\Models\AppSetting::updateOrCreate(
            ['key' => 'school_latitude'],
            ['value' => '-6.894980']
        );
        \App\Models\AppSetting::updateOrCreate(
            ['key' => 'school_longitude'],
            ['value' => '107.124270']
        );
        return 'Testing school coordinates updated to -6.894980, 107.124270 successfully!';
    } catch (\Exception $e) {
        return 'Error: ' . $e->getMessage();
    }
});
