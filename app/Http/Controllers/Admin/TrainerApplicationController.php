<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Task\ApproveTaskApplicationAction;
use App\Actions\Task\RejectTaskApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveTrainerApplicationRequest;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrainerApplicationController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Показывает детали заявки на тренажёр.
     */
    public function show(Task $task): Response
    {
        $this->tasks->ensurePendingApplication($task);

        $task->load('user:id,login,email');

        return Inertia::render('admin/applications/trainers/Show', [
            'application' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'content' => $task->content,
                'reference_code' => $task->reference_code,
                'answer' => $task->answer,
                'author_login' => $task->user?->login,
                'author_email' => $task->user?->email,
                'created_at' => $task->created_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Одобряет заявку и публикует тренажёр.
     */
    public function approve(
        ApproveTrainerApplicationRequest $request,
        ApproveTaskApplicationAction $approve,
        Task $task,
    ): RedirectResponse {
        $approve->execute($task, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Заявка одобрена, тренажёр опубликован.',
        ]);

        return to_route('admin.index', ['tab' => 'applications']);
    }

    /**
     * Отклоняет заявку на тренажёр.
     */
    public function reject(RejectTaskApplicationAction $reject, Task $task): RedirectResponse
    {
        $reject->execute($task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Заявка отклонена.',
        ]);

        return to_route('admin.index', ['tab' => 'applications']);
    }
}