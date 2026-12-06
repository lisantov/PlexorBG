<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Task\CreateTaskAction;
use App\Actions\Task\ArchiveTaskAction;
use App\Actions\Task\UpdateTaskAction;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainerRequest;
use App\Http\Requests\Admin\UpdateTrainerRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrainerController extends Controller
{
    /**
     * Форма создания тренажёра администратором.
     */
    public function create(): Response
    {
        return Inertia::render('admin/trainers/Create');
    }

    /**
     * Публикует новый тренажёр сразу в статусе approved.
     */
    public function store(StoreTrainerRequest $request, CreateTaskAction $createTask): RedirectResponse
    {
        $createTask->execute($request->user(), $request->validated(), TaskStatus::APPROVED);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр опубликован.',
        ]);

        return to_route('admin.index', ['tab' => 'trainers']);
    }

    /**
     * Форма редактирования тренажёра.
     */
    public function edit(Task $task): Response
    {
        return Inertia::render('admin/trainers/Edit', [
            'trainer' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'content' => $task->content,
                'reference_code' => $task->reference_code,
                'answer' => $task->answer,
                'status' => $task->status()->value,
            ],
        ]);
    }

    /**
     * Сохраняет изменения тренажёра.
     */
    public function update(UpdateTrainerRequest $request, UpdateTaskAction $updateTask, Task $task): RedirectResponse
    {
        $data = [
            'title' => $request->string('title')->toString(),
            'description' => $request->string('description')->toString(),
            'content' => $request->string('content')->toString(),
            'reference_code' => $request->string('reference_code')->toString(),
            'answer' => $request->string('answer')->toString(),
        ];

        if ($request->filled('status')) {
            $status = TaskStatus::tryFrom($request->string('status')->toString());
            if ($status !== null) {
                $data['status'] = $status;
            }
        }

        $updateTask->execute($task, $data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр обновлён.',
        ]);

        return to_route('admin.index', ['tab' => 'trainers']);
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

        return to_route('admin.index', ['tab' => 'trainers']);
    }
}