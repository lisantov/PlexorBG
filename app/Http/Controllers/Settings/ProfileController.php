<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Сохраняет изменения профиля.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->users->updateProfile($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('settings.index');
    }
}