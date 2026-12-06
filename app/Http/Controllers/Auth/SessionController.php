<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * Форма входа в систему.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Login');
    }

    /**
     * Выполняет аутентификацию пользователя.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->login(
            $request,
            $request->string('identifier')->toString(),
            $request->string('password')->toString(),
            $request->boolean('remember'),
        );

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /**
     * Завершает сеанс пользователя.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout($request);

        return redirect()->route('home');
    }
}