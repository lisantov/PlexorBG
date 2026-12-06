<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\CommentaryService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrainerController extends Controller
{
    public function __construct(
        private readonly TaskService $tasks,
        private readonly CommentaryService $comments,
    ) {}

    /**
     * Отображает каталог опубликованных тренажёров.
     */
    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('search')->toString();

        return Inertia::render('trainers/Index', $this->tasks->listApprovedForIndex(
            $sort,
            $search,
            $request->user()
        ));
    }

    /**
     * Отображает страницу тренажёра с решениями и комментариями.
     */
    public function show(Request $request, Task $task): Response
    {
        $tab = $request->string('tab')->toString();
        $solutionSort = $request->string('solution_sort')->toString();

        return Inertia::render('trainers/Show', $this->tasks->showApprovedPayload(
            $task,
            $request->user(),
            $tab,
            $solutionSort,
            $this->comments
        ));
    }
}