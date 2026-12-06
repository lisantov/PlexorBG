<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('settings', [AccountController::class, 'show'])->name('settings.index');

    Route::redirect('settings/profile', '/settings')->name('profile.edit');
    Route::redirect('settings/security', '/settings')->name('security.edit');
    Route::redirect('settings/appearance', '/settings')->name('appearance.edit');

    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');
});