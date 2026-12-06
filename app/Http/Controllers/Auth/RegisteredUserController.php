<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * Форма регистрации нового пользователя.
     */
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    /**
     * Регистрирует пользователя и выполняет вход.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = $this->auth->register(
            $request->string('login')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
        );

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('home');
    }
}