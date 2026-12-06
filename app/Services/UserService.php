<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserService
{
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

    public function parseBlockedFilter(string $value): ?bool
    {
        return match ($value) {
            'blocked' => true,
            'active' => false,
            default => null,
        };
    }

    private function normalizeSearch(string $search): string
    {
        $search = trim($search);
        if (strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        return $search;
    }

    public function updateProfile(User $user, array $data): void
    {
        $user->fill($data);
        $user->save();
    }

    public function deleteAccount(User $user, Request $request): void
    {
        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->forceFill([
            $user->getAuthPasswordName() => $password,
        ])->save();
    }
}
