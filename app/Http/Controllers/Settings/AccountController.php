<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Единая страница настроек аккаунта.
     */
    public function show(Request $request): Response
    {
        return Inertia::render('settings/Account', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }
}