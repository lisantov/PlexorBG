<?php

use App\Http\Controllers\Commentary\LikeController as CommentaryLikeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserSolutionsController;
use App\Http\Controllers\News\CommentaryController as NewsCommentaryController;
use App\Http\Controllers\News\LikeController as NewsLikeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\TaskApplicationController;
use App\Http\Controllers\TaskApplicationModerationController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\Tasks\CommentaryController as TaskCommentaryController;
use App\Http\Controllers\Tasks\LikeController as TaskLikeController;
use App\Http\Controllers\Tasks\SolutionCommentaryController;
use App\Http\Controllers\Tasks\SolutionLikeController;
use App\Http\Controllers\Tasks\SolveController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('news', [NewsController::class, 'index'])->name('news.index');
Route::get('news/{news}', [NewsController::class, 'show'])->name('news.show');
Route::middleware(['auth'])->post('news/{news}/comments', [NewsCommentaryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('news.comments.store');
Route::middleware(['auth'])->post('comments/{commentary}/like', [CommentaryLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('comments.like.toggle');
Route::middleware(['auth'])->post('news/{news}/like', [NewsLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('news.like.toggle');
Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
Route::middleware(['auth'])->post('tasks/{task}/comments', [TaskCommentaryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('tasks.comments.store');
Route::middleware(['auth'])->post('tasks/{task}/like', [TaskLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('tasks.like.toggle');
Route::middleware(['auth'])->post('tasks/solutions/{solution}/comments', [SolutionCommentaryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('tasks.solutions.comments.store');
Route::middleware(['auth'])->post('tasks/solutions/{solution}/like', [SolutionLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('tasks.solutions.like.toggle');
Route::middleware(['auth'])->group(function () {
    Route::get('tasks/{task}/solve', [SolveController::class, 'show'])->name('tasks.solve');
    Route::get('tasks/{task}/solve/poll', [SolveController::class, 'poll'])
        ->name('tasks.solve.poll');
    Route::post('tasks/{task}/solve/submit', [SolveController::class, 'submit'])
        ->middleware('throttle:30,1')
        ->name('tasks.solve.submit');
    Route::post('tasks/{task}/solve/finish', [SolveController::class, 'finish'])
        ->middleware('throttle:10,1')
        ->name('tasks.solve.finish');
    Route::post('tasks/{task}/solve/reset', [SolveController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('tasks.solve.reset');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('profile', '/settings')->name('profile.index');
    Route::get('my-solutions', [UserSolutionsController::class, 'index'])->name('user.solutions.index');

    Route::redirect('dashboard', '/')->name('dashboard');

    Route::middleware('not.admin')->group(function () {
        Route::get('task-applications', [TaskApplicationController::class, 'index'])
            ->name('task-applications.index');
        Route::get('task-applications/create', [TaskApplicationController::class, 'create'])
            ->name('task-applications.create');
        Route::post('task-applications', [TaskApplicationController::class, 'store'])
            ->name('task-applications.store');
    });

    Route::middleware('moderate.tasks')->prefix('task-applications/moderation')->name('task-applications.moderation.')->group(function () {
        Route::get('/', [TaskApplicationModerationController::class, 'index'])->name('index');
        Route::get('{task}', [TaskApplicationModerationController::class, 'show'])->name('show');
        Route::post('{task}/approve', [TaskApplicationModerationController::class, 'approve'])->name('approve');
        Route::post('{task}/reject', [TaskApplicationModerationController::class, 'reject'])->name('reject');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
