<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Task\CreateTaskAction;
use App\Actions\Task\DeleteTaskAction;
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
            ],
        ]);
    }

    /**
     * Сохраняет изменения тренажёра.
     */
    public function update(UpdateTrainerRequest $request, UpdateTaskAction $updateTask, Task $task): RedirectResponse
    {
        $updateTask->execute($task, [
            'title' => $request->string('title')->toString(),
            'description' => $request->string('description')->toString(),
            'content' => $request->string('content')->toString(),
            'reference_code' => $request->string('reference_code')->toString(),
            'answer' => $request->string('answer')->toString(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр обновлён.',
        ]);

        return to_route('admin.index', ['tab' => 'trainers']);
    }

    /**
     * Удаляет тренажёр.
     */
    public function destroy(Task $task, DeleteTaskAction $deleteTask): RedirectResponse
    {
        $deleteTask->execute($task);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Тренажёр удалён.',
        ]);

        return to_route('admin.index', ['tab' => 'trainers']);
    }
}