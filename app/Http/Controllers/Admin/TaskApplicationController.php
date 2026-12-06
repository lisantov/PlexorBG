<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Task\ApproveTaskApplicationAction;
use App\Actions\Task\RejectTaskApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveTaskApplicationRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskApplicationController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Показывает детали заявки на тренажёр.
     */
    public function show(Request $request, Task $task): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->ensureUserCanModerateApplication($task, $user);

        $task->load('user:id,login,email');

        return Inertia::render('admin/applications/tasks/Show', [
            'application' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'content' => $task->content,
                'reference_code' => $task->referenceBody(),
                'function_parameters' => $task->functionParameters(),
                'sample_input' => $task->sample_input,
                'answer' => $task->answer,
                'author_login' => $task->user?->login,
                'author_email' => $task->user?->email,
                'created_at' => $task->created_at?->toIso8601String(),
                'test_generation_status' => $task->testGenerationStatus()->value,
                'test_generation_error' => $task->test_generation_error,
            ],
            'applicationsListHref' => route('admin.applications.index'),
        ]);
    }

    /**
     * Одобряет заявку и публикует тренажёр.
     */
    public function approve(
        ApproveTaskApplicationRequest $request,
        ApproveTaskApplicationAction $approve,
        Task $task,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->ensureUserCanModerateApplication($task, $user);

        $approve->execute($task, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Запущена генерация автотестов. Тренажёр будет опубликован после успешной проверки эталона.',
        ]);

        return to_route('admin.applications.index');
    }

    /**
     * Отклоняет заявку на тренажёр.
     */
    public function reject(Request $request, RejectTaskApplicationAction $reject, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->ensureUserCanModerateApplication($task, $user);

        $reject->execute($task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Заявка отклонена.',
        ]);

        return to_route('admin.applications.index');
    }
}