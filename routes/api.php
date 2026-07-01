<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\RankingController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\AdminSettingsController;
use App\Http\Controllers\Api\AiAnalysisController;
use App\Http\Controllers\Api\MonthlyClassScoreController;
use App\Http\Controllers\Api\StudentProfileController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/student/login', [AuthController::class, 'studentLogin']);
Route::post('/teacher/login', [AuthController::class, 'teacherLogin']);

Route::middleware('auth.custom')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/student/profile', [StudentProfileController::class, 'show'])->middleware('role:student');
    
    // AI Classroom Analysis
    Route::post('/ai/analyze-class', [AiAnalysisController::class, 'analyze']);
    Route::get('/monthly-class-scores', [MonthlyClassScoreController::class, 'index']);

    // Submissions & logs
    Route::post('/piket/submissions', [SubmissionController::class, 'store'])->middleware('role:student');
    Route::get('/piket/submissions', [SubmissionController::class, 'history']);
    Route::get('/piket/submissions/{id}', [SubmissionController::class, 'show']);
    Route::get('/piket/history', [SubmissionController::class, 'history']);

    // Rankings
    Route::get('/rankings', [RankingController::class, 'index']);
    Route::get('/rankings/daily', function (Illuminate\Http\Request $request) {
        $request->merge(['interval' => 'daily']);
        return app(RankingController::class)->index($request);
    });
    Route::get('/rankings/weekly', function (Illuminate\Http\Request $request) {
        $request->merge(['interval' => 'weekly']);
        return app(RankingController::class)->index($request);
    });
    Route::get('/rankings/monthly', function (Illuminate\Http\Request $request) {
        $request->merge(['interval' => 'monthly']);
        return app(RankingController::class)->index($request);
    });
    Route::get('/rankings/cleanest-day', [RankingController::class, 'cleanestDay']);
    Route::get('/rankings/class', [RankingController::class, 'cleanestDay']);

    // Schedules
    Route::get('/schedule', [ScheduleController::class, 'index']);
    Route::get('/schedule/my-team', [ScheduleController::class, 'myTeam'])->middleware('role:student');
    Route::get('/piket/today-duty', [ScheduleController::class, 'todayDuty'])->middleware('role:student');
    Route::post('/piket/teams', [ScheduleController::class, 'storeTeam'])->middleware('role:teacher');
    Route::post('/piket/teams/{id}/students', [ScheduleController::class, 'assignStudents'])->middleware('role:teacher');
    Route::post('/piket/schedule', [ScheduleController::class, 'storeSchedule'])->middleware('role:teacher');
    Route::post('/piket/class-schedule', [ScheduleController::class, 'setClassSchedule'])->middleware('role:teacher');
    Route::get('/piket/schedule/{id}', [ScheduleController::class, 'showSchedule']);
    Route::put('/piket/schedule/{id}', [ScheduleController::class, 'updateSchedule'])->middleware('role:teacher');
    Route::delete('/piket/schedule/{id}', [ScheduleController::class, 'destroySchedule'])->middleware('role:teacher');

    // PLH Teacher Verification
    Route::get('/piket/verification-queue', [VerificationController::class, 'queue'])->middleware('role:teacher:plh');
    Route::post('/piket/verify', [VerificationController::class, 'verify'])->middleware('role:teacher:plh');
    Route::get('/class/monitor', [VerificationController::class, 'monitor'])->middleware('role:teacher');

    // App Settings & Holidays
    Route::get('/settings', [AdminSettingsController::class, 'index']);
    Route::get('/settings/holidays', [AdminSettingsController::class, 'listHolidays']);
    Route::post('/settings/holidays', [AdminSettingsController::class, 'storeHoliday'])->middleware('role:admin');
    Route::delete('/settings/holidays/{id}', [AdminSettingsController::class, 'destroyHoliday'])->middleware('role:admin');
    Route::post('/settings/geofence', [AdminSettingsController::class, 'updateGeofence'])->middleware('role:admin');
    Route::post('/settings/time-window', [AdminSettingsController::class, 'updateTimeWindow'])->middleware('role:admin');
});
