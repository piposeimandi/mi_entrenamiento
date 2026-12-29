<?php

use App\Http\Controllers\BodyMetricController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [WorkoutController::class, 'index'])->name('dashboard');
    Route::post('/workouts', [WorkoutController::class, 'store'])->name('workouts.store');
    Route::get('/export.json', [WorkoutController::class, 'export'])->name('workouts.export');
    Route::get('/manual', [ManualController::class, 'index'])->name('manual.index');
    Route::post('/metrics', [BodyMetricController::class, 'store'])->name('metrics.store');

    Route::patch('/notifications', [NotificationPreferenceController::class, 'update'])->name('notifications.update');
    Route::post('/notifications/schedules', [NotificationPreferenceController::class, 'storeSchedule'])->name('notifications.schedules.store');
    Route::delete('/notifications/schedules/{schedule}', [NotificationPreferenceController::class, 'destroySchedule'])->name('notifications.schedules.destroy');

    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscriptions.store');
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.subscriptions.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
