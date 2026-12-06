<?php

namespace App\Http\Controllers;

use App\Actions\Task\ApproveTaskApplicationAction;
use App\Actions\Task\RejectTaskApplicationAction;
use App\Http\Requests\Admin\ApproveTaskApplicationRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskApplicationModerationController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Список заявок, доступных модератору для рассмотрения.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        if ($user === null || ! $user->canModerateTaskApplications()) {
            abort(403);
        }

        $applications = $user->isAdmin()
            ? $this->tasks->listPendingApplicationsForAdmin()
            : $this->tasks->listPendingApplicationsForModerator($user);

        return Inertia::render('tasks/applications/ModerationIndex', [
            'applications' => $applications,
        ]);
    }

    /**
     * Карточка заявки для модерации.
     */
    public function show(Request $request, Task $task): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->ensureUserCanModerateApplication($task, $user);

        $task->load('user:id,login,email');

        return Inertia::render('admin/applications/tasks/Show', [
            'application' => $this->applicationPayload($task),
            'applicationsListHref' => $this->applicationsListHref($user),
            'useModerationRoutes' => ! $user->isAdmin(),
        ]);
    }

    /**
     * Одобряет заявку.
     */
    public function approve(
        ApproveTaskApplicationRequest $request,
        ApproveTaskApplicationAction $approve,
        Task $task,
    ): RedirectResponse {
        $user = $request->user();
        $this->tasks->ensureUserCanModerateApplication($task, $user);

        $approve->execute($task, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Запущена генерация автотестов. Тренажёр будет опубликован после успешной проверки эталона.',
        ]);

        return redirect($this->applicationsListHref($user));
    }

    /**
     * Отклоняет заявку.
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

        return redirect($this->applicationsListHref($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationPayload(Task $task): array
    {
        return [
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
        ];
    }

    private function applicationsListHref(User $user): string
    {
        if ($user->isAdmin()) {
            return route('admin.applications.index');
        }

        return route('task-applications.moderation.index');
    }
}
