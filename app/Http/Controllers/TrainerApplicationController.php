<?php

namespace App\Http\Controllers;

use App\Actions\Task\CreateTaskAction;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreTrainerApplicationRequest;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrainerApplicationController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    /**
     * Показывает список заявок текущего пользователя.
     */
    public function index(): Response
    {
        return Inertia::render('trainers/applications/Index', [
            'applications' => $this->tasks->userApplications(request()->user()),
        ]);
    }

    /**
     * Форма создания новой заявки на тренажёр.
     */
    public function create(): Response
    {
        return Inertia::render('trainers/applications/Create');
    }

    /**
     * Сохраняет заявку на рассмотрение администратором.
     */
    public function store(
        StoreTrainerApplicationRequest $request,
        CreateTaskAction $createTask,
    ): RedirectResponse {
        $createTask->execute($request->user(), $request->validated(), TaskStatus::CREATED);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Заявка отправлена. Мы рассмотрим её в ближайшее время.',
        ]);

        return to_route('trainer-applications.index');
    }
}