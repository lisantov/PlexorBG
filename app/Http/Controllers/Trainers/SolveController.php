<?php

namespace App\Http\Controllers\Trainers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trainers\FinishSolutionSessionRequest;
use App\Http\Requests\Trainers\StoreSolutionCodeRequest;
use App\Models\Task;
use App\Services\SolutionService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SolveController extends Controller
{
    public function __construct(
        private readonly SolutionService $solutions,
        private readonly TaskService $tasks,
    ) {}

    /**
     * Открывает редактор решения для тренажёра.
     */
    public function show(Task $task): Response|RedirectResponse
    {
        $user = request()->user();
        abort_if($user === null, 403);

        $session = $this->solutions->findOrCreateSession($user, $task);

        return Inertia::render('trainers/Solve', [
            'trainer' => $this->tasks->solveTrainerPayload($task),
            'session' => [
                'id' => $session->id,
                'code' => $session->payload,
            ],
        ]);
    }

    /**
     * Отправляет код решения на публикацию.
     */
    public function submit(StoreSolutionCodeRequest $request, Task $task): RedirectResponse
    {
        $this->solutions->submit(
            $request->user(),
            $task,
            $request->string('code')->toString(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Решение отправлено.',
        ]);

        return to_route('trainers.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]);
    }

    /**
     * Завершает сессию решения без публикации.
     */
    public function finish(FinishSolutionSessionRequest $request, Task $task): RedirectResponse
    {
        $code = $request->filled('code') ? $request->string('code')->toString() : null;
        $this->solutions->finish($request->user(), $task, $code);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Сессия завершена.',
        ]);

        return to_route('trainers.show', $task);
    }

    /**
     * Сбрасывает код в редакторе.
     */
    public function reset(Task $task): RedirectResponse
    {
        $user = request()->user();
        abort_if($user === null, 403);

        $this->solutions->reset($user, $task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Код в редакторе сброшен.',
        ]);

        return back();
    }
}