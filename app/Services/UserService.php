<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserService
{
    /**
     * Сохраняет изменения профиля пользователя.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): void
    {
        $user->fill($data);
        $user->save();
    }

    /**
     * Удаляет аккаунт пользователя и завершает его сеанс.
     */
    public function deleteAccount(User $user, Request $request): void
    {
        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Обновляет пароль пользователя.
     */
    public function updatePassword(User $user, string $password): void
    {
        $user->forceFill([
            $user->getAuthPasswordName() => $password,
        ])->save();
    }
}