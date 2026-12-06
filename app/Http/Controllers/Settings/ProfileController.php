<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Форма редактирования профиля.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile');
    }

    /**
     * Сохраняет изменения профиля.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->users->updateProfile($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Удаляет аккаунт пользователя.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $this->users->deleteAccount($request->user(), $request);

        return redirect('/');
    }
}