<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LiveMonitorController;
use App\Http\Controllers\LearningSessionController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentClassroomController;
use App\Http\Controllers\AnalyticsController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn() => redirect()->route('admin.users.index'))->name('dashboard');
        Route::resource('users', AdminUserController::class)->except(['show']);
    });

Route::middleware(['auth', 'role:admin|lecturer'])->group(function () {
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');

    Route::get('/live-monitor/{session?}', [LiveMonitorController::class, 'index'])->name('live-monitor.index');
    Route::post('/live-monitor/{session}/chat', [LiveMonitorController::class, 'storeChat'])->name('live-monitor.chat');
    Route::get('/live-monitor/{session}/stats', [LiveMonitorController::class, 'stats'])->name('live-monitor.stats');
    Route::resource('courses', CourseController::class);
    Route::resource('courses.sessions', LearningSessionController::class)
        ->shallow()
        ->except(['index']);
});
Route::middleware(['auth', 'role:student'])
    ->prefix('classroom')
    ->name('classroom.')
    ->group(function () {
        Route::get('/', [StudentClassroomController::class, 'index'])->name('index');
        Route::get('/sessions/{session}', [StudentClassroomController::class, 'show'])->name('sessions.show');
        Route::post('/sessions/{session}/chat', [StudentClassroomController::class, 'storeChat'])->name('sessions.chat');
        Route::get('/sessions/{session}/chats', [StudentClassroomController::class, 'chats'])->name('sessions.chats');
        Route::post('/sessions/{session}/face', [StudentClassroomController::class, 'storeFace'])->name('sessions.face');
        Route::post('/sessions/{session}/camera-off', [StudentClassroomController::class, 'cameraOff'])->name('sessions.camera-off');
    });
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
