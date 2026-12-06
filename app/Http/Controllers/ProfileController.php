<?php

namespace App\Http\Controllers;

use App\Services\SolutionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly SolutionService $solutions) {}

    /**
     * Показывает профиль и опубликованные решения пользователя.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile', [
            'solutions' => $this->solutions->listForProfile($user),
        ]);
    }
}