<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Показывает краткую информацию о профиле пользователя.
     */
    public function show(Request $request): Response
    {
        return Inertia::render('Profile');
    }
}