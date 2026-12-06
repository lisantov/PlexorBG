<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\FinishSolutionSessionRequest;
use App\Http\Requests\Tasks\StoreSolutionCodeRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\SolutionService;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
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

        if ($redirect = $this->redirectAfterPublication($user, $task)) {
            return $redirect;
        }

        $session = $this->solutions->findOrCreateSession($user, $task);

        return Inertia::render('tasks/Solve', [
            'task' => $this->tasks->solveTaskPayload($task),
            'session' => $this->solutions->sessionPayloadForEditor($session),
        ]);
    }

    /**
     * Статус проверки для polling без создания новой сессии.
     */
    public function poll(Task $task): JsonResponse
    {
        $user = request()->user();
        abort_if($user === null, 403);

        if ($this->solutions->takePublicationCelebration($user, $task)) {
            return response()->json([
                'redirect' => route('tasks.show', [
                    'task' => $task,
                    'tab' => 'solutions',
                ]),
                'toast' => [
                    'type' => 'success',
                    'message' => 'Решение прошло все тесты и опубликовано.',
                ],
            ]);
        }

        $session = $this->solutions->optionalActiveSession($user, $task);

        return response()->json([
            'session' => $session !== null
                ? $this->solutions->sessionPayloadForEditor($session)
                : null,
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
            'type' => 'info',
            'message' => 'Проверка решения…',
        ]);

        return to_route('tasks.solve', $task);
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

        return to_route('tasks.show', $task);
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

    private function redirectAfterPublication(User $user, Task $task): ?RedirectResponse
    {
        if (! $this->solutions->takePublicationCelebration($user, $task)) {
            return null;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Решение прошло все тесты и опубликовано.',
        ]);

        return to_route('tasks.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]);
    }
}
