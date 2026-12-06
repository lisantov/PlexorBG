<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SecurityController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Обновляет пароль пользователя.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $this->users->updatePassword($request->user(), $request->password);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return to_route('settings.index');
    }
}