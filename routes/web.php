<?php

use App\Http\Controllers\Commentary\LikeController as CommentaryLikeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserSolutionsController;
use App\Http\Controllers\News\CommentaryController as NewsCommentaryController;
use App\Http\Controllers\News\LikeController as NewsLikeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\TrainerApplicationController;
use App\Http\Controllers\TrainerApplicationModerationController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\Trainers\CommentaryController as TrainerCommentaryController;
use App\Http\Controllers\Trainers\LikeController as TrainerLikeController;
use App\Http\Controllers\Trainers\SolutionCommentaryController;
use App\Http\Controllers\Trainers\SolutionLikeController;
use App\Http\Controllers\Trainers\SolveController;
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
Route::get('trainers', [TrainerController::class, 'index'])->name('trainers.index');
Route::get('trainers/{task}', [TrainerController::class, 'show'])->name('trainers.show');
Route::middleware(['auth'])->post('trainers/{task}/comments', [TrainerCommentaryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('trainers.comments.store');
Route::middleware(['auth'])->post('trainers/{task}/like', [TrainerLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('trainers.like.toggle');
Route::middleware(['auth'])->post('trainers/solutions/{solution}/comments', [SolutionCommentaryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('trainers.solutions.comments.store');
Route::middleware(['auth'])->post('trainers/solutions/{solution}/like', [SolutionLikeController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('trainers.solutions.like.toggle');
Route::middleware(['auth'])->group(function () {
    Route::get('trainers/{task}/solve', [SolveController::class, 'show'])->name('trainers.solve');
    Route::post('trainers/{task}/solve/submit', [SolveController::class, 'submit'])
        ->middleware('throttle:30,1')
        ->name('trainers.solve.submit');
    Route::post('trainers/{task}/solve/finish', [SolveController::class, 'finish'])
        ->middleware('throttle:10,1')
        ->name('trainers.solve.finish');
    Route::post('trainers/{task}/solve/reset', [SolveController::class, 'reset'])
        ->middleware('throttle:10,1')
        ->name('trainers.solve.reset');
});

Route::middleware(['auth'])->group(function () {
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.index');
    Route::get('my-solutions', [UserSolutionsController::class, 'index'])->name('user.solutions.index');

    Route::redirect('dashboard', '/')->name('dashboard');

    Route::middleware('not.admin')->group(function () {
        Route::get('trainer-applications', [TrainerApplicationController::class, 'index'])
            ->name('trainer-applications.index');
        Route::get('trainer-applications/create', [TrainerApplicationController::class, 'create'])
            ->name('trainer-applications.create');
        Route::post('trainer-applications', [TrainerApplicationController::class, 'store'])
            ->name('trainer-applications.store');
    });

    Route::middleware('moderate.trainers')->prefix('trainer-applications/moderation')->name('trainer-applications.moderation.')->group(function () {
        Route::get('/', [TrainerApplicationModerationController::class, 'index'])->name('index');
        Route::get('{task}', [TrainerApplicationModerationController::class, 'show'])->name('show');
        Route::post('{task}/approve', [TrainerApplicationModerationController::class, 'approve'])->name('approve');
        Route::post('{task}/reject', [TrainerApplicationModerationController::class, 'reject'])->name('reject');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
