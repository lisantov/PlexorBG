<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserService
{
    /**
     * Список пользователей для админ-панели.
     *
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(
        string $search,
        string $sort,
        ?string $roleName,
        ?bool $blocked,
    ): array {
        $search = $this->normalizeSearch($search);

        $query = User::query()->with('role:id,name');

        if ($roleName !== null && $roleName !== '' && $roleName !== 'all') {
            $query->whereHas('role', fn ($q) => $q->where('name', $roleName));
        }

        if ($blocked !== null) {
            $query->where('is_blocked', $blocked);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $pattern = '%'.addcslashes($search, '%_\\').'%';
                $q->where('login', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern);
            });
        }

        if ($sort === 'login') {
            $query->orderBy('login');
        } else {
            $query->latest();
        }

        return $query
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'login' => $user->login,
                'email' => $user->email,
                'role' => $user->role?->name,
                'is_blocked' => $user->is_blocked,
                'created_at' => $user->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Обновляет данные пользователя из админ-панели.
     *
     * @param  array{login: string, email: string, role_id: string, is_blocked?: bool}  $data
     */
    public function updateFromAdmin(User $user, array $data): void
    {
        $user->fill([
            'login' => $data['login'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'is_blocked' => (bool) ($data['is_blocked'] ?? false),
        ]);
        $user->save();
    }

    /**
     * Разбирает фильтр блокировки пользователей.
     */
    public function parseBlockedFilter(string $value): ?bool
    {
        return match ($value) {
            'blocked' => true,
            'active' => false,
            default => null,
        };
    }

    /**
     * Обрезает строку поиска.
     */
    private function normalizeSearch(string $search): string
    {
        $search = trim($search);
        if (strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        return $search;
    }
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