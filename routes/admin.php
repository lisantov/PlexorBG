<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\TaskApplicationController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('news', [DashboardController::class, 'news'])->name('news.index');
    Route::get('tasks', [DashboardController::class, 'tasks'])->name('tasks.index');
    Route::get('applications', [DashboardController::class, 'applications'])->name('applications.index');
    Route::get('users', [DashboardController::class, 'users'])->name('users.index');

    Route::get('news/create', [NewsController::class, 'create'])->name('news.create');
    Route::post('news', [NewsController::class, 'store'])->name('news.store');
    Route::get('news/{news}/edit', [NewsController::class, 'edit'])->name('news.edit');
    Route::put('news/{news}', [NewsController::class, 'update'])->name('news.update');
    Route::delete('news/{news}', [NewsController::class, 'destroy'])->name('news.destroy');

    Route::get('tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::middleware('moderate.tasks')->group(function () {
        Route::get('applications/tasks/{task}', [TaskApplicationController::class, 'show'])
            ->name('task-applications.show');
        Route::post('applications/tasks/{task}/approve', [TaskApplicationController::class, 'approve'])
            ->name('task-applications.approve');
        Route::post('applications/tasks/{task}/reject', [TaskApplicationController::class, 'reject'])
            ->name('task-applications.reject');
    });

    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
});
