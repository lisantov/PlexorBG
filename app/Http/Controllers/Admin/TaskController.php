<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Task\ArchiveTaskAction;
use App\Actions\Task\CreateTaskAction;
use App\Actions\Task\UpdateTaskAction;
use App\Services\TaskTestGenerationService;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Http\Requests\Admin\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function __construct(private readonly TaskTestGenerationService $testGeneration) {}
    /**
     * Форма создания тренажёра администратором.
     */
    public function create(): Response
    {
        return Inertia::render('admin/tasks/Create');
    }

    /**
     * Публикует новый тренажёр сразу в статусе approved.
     */
    public function store(TaskRequest $request, CreateTaskAction $createTask): RedirectResponse
    {
        $task = $createTask->execute($request->user(), $request->validated(), TaskStatus::CREATED);
        $this->testGeneration->scheduleAdminPublish($task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Запущена генерация автотестов. Тренажёр появится в каталоге после успешной проверки эталона.',
        ]);

        return to_route('admin.tasks.index');
    }

    /**
     * Форма редактирования тренажёра.
     */
    public function edit(Task $task): Response
    {
        return Inertia::render('admin/tasks/Edit', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'content' => $task->content,
                'reference_code' => $task->referenceBody(),
                'function_parameters' => $task->functionParameters(),
                'sample_input' => $task->sample_input,
                'answer' => $task->answer,
                'status' => $task->status()->value,
                'automated_test_code' => $task->automated_test_code,
                'test_generation_status' => $task->testGenerationStatus()->value,
                'test_generation_error' => $task->test_generation_error,
                'tests_generated_at' => $task->tests_generated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Сохраняет изменения тренажёра.
     */
    public function update(UpdateTaskRequest $request, UpdateTaskAction $updateTask, Task $task): RedirectResponse
    {
        $data = [
            'title' => $request->string('title')->toString(),
            'description' => $request->string('description')->toString(),
            'content' => $request->string('content')->toString(),
            'reference_code' => $request->string('reference_code')->toString(),
            'function_parameters' => $request->string('function_parameters')->toString(),
            'sample_input' => $request->filled('sample_input')
                ? $request->string('sample_input')->toString()
                : null,
            'answer' => $request->string('answer')->toString(),
        ];

        if ($request->filled('status')) {
            $status = TaskStatus::tryFrom($request->string('status')->toString());
            if ($status !== null) {
                $data['status'] = $status;
            }
        }

        $previousBody = $task->referenceBody();
        $previousParameters = $task->functionParameters();
        $wasApproved = $task->status() === TaskStatus::APPROVED;

        $updateTask->execute($task, $data);

        $task->refresh();

        $referenceChanged = $task->referenceBody() !== $previousBody
            || $task->functionParameters() !== $previousParameters;

        if ($wasApproved && $referenceChanged) {
            $this->testGeneration->scheduleRegeneration($task);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр обновлён.',
        ]);

        return to_route('admin.tasks.index');
    }

    /**
     * Удаляет тренажёр.
     */
    public function destroy(Task $task, ArchiveTaskAction $archiveTask): RedirectResponse
    {
        $archiveTask->execute($task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр архивирован.',
        ]);

        return to_route('admin.tasks.index');
    }
}
