<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Форма редактирования пользователя.
     */
    public function edit(User $user): Response
    {
        $user->load('role:id,name');

        $roles = Role::query()->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/users/Edit', [
            'user' => [
                'id' => $user->id,
                'login' => $user->login,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'role_name' => $user->role?->name,
                'is_blocked' => $user->is_blocked,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'roles' => $roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->all(),
        ]);
    }

    /**
     * Сохраняет изменения пользователя из админ-панели.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->users->updateFromAdmin($user, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Пользователь обновлён.',
        ]);

        return to_route('admin.index', ['tab' => 'users']);
    }
}