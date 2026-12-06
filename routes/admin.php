<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\TrainerApplicationController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    Route::get('news/create', [NewsController::class, 'create'])->name('news.create');
    Route::post('news', [NewsController::class, 'store'])->name('news.store');
    Route::get('news/{news}/edit', [NewsController::class, 'edit'])->name('news.edit');
    Route::put('news/{news}', [NewsController::class, 'update'])->name('news.update');
    Route::delete('news/{news}', [NewsController::class, 'destroy'])->name('news.destroy');

    Route::get('trainers/create', [TrainerController::class, 'create'])->name('trainers.create');
    Route::post('trainers', [TrainerController::class, 'store'])->name('trainers.store');
    Route::get('trainers/{task}/edit', [TrainerController::class, 'edit'])->name('trainers.edit');
    Route::put('trainers/{task}', [TrainerController::class, 'update'])->name('trainers.update');
    Route::delete('trainers/{task}', [TrainerController::class, 'destroy'])->name('trainers.destroy');

    Route::middleware('moderate.trainers')->group(function () {
        Route::get('applications/trainers/{task}', [TrainerApplicationController::class, 'show'])
            ->name('trainer-applications.show');
        Route::post('applications/trainers/{task}/approve', [TrainerApplicationController::class, 'approve'])
            ->name('trainer-applications.approve');
        Route::post('applications/trainers/{task}/reject', [TrainerApplicationController::class, 'reject'])
            ->name('trainer-applications.reject');
    });

    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
});
