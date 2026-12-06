<?php

namespace App\Http\Controllers;

use App\Services\SolutionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserSolutionsController extends Controller
{
    public function __construct(private readonly SolutionService $solutions) {}

    /**
     * Показывает список решений текущего пользователя.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('profile/Solutions', [
            'solutions' => $this->solutions->listForProfile($request->user()),
        ]);
    }
}