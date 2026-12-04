<?php

namespace App\Http\Controllers\Trainers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Trainers\FinishSolutionSessionRequest;
use App\Http\Requests\Trainers\StoreSolutionCodeRequest;
use App\Models\Task;
use App\Services\Trainers\SolutionSessionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SolveController extends Controller
{
    public function __construct(private readonly SolutionSessionService $sessions) {}

    public function show(Task $task): Response|RedirectResponse
    {
        $user = request()->user();
        abort_if($user === null, 403);

        $session = $this->sessions->findOrCreate($user, $task);

        return Inertia::render('trainers/Solve', [
            'trainer' => $this->trainerPayload($task),
            'session' => [
                'id' => $session->id,
                'code' => $session->payload,
            ],
        ]);
    }

    public function submit(StoreSolutionCodeRequest $request, Task $task): RedirectResponse
    {
        $user = $request->user();
        $code = $request->string('code')->toString();

        $this->sessions->submit($user, $task, $code);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Решение отправлено.',
        ]);

        return to_route('trainers.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]);
    }

    public function finish(FinishSolutionSessionRequest $request, Task $task): RedirectResponse
    {
        $user = $request->user();
        $code = $request->filled('code') ? $request->string('code')->toString() : null;
        $this->sessions->finish($user, $task, $code);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Сессия завершена.',
        ]);

        return to_route('trainers.show', $task);
    }

    public function reset(Task $task): RedirectResponse
    {
        $user = request()->user();
        abort_if($user === null, 403);
        $this->sessions->reset($user, $task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Код в редакторе сброшен.',
        ]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function trainerPayload(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'content' => $task->content,
        ];
    }
}
