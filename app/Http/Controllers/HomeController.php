<?php

namespace App\Http\Controllers;

use App\Services\NewsService;
use App\Services\TaskService;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly NewsService $news,
        private readonly TaskService $tasks,
    ) {}

    /**
     * Отображает главную страницу с новостями и топом тренажёров.
     */
    public function index(): Response
    {
        return Inertia::render('Home', [
            'latest_news' => $this->news->latestForHome(),
            'top_trainers' => [
                'day' => $this->tasks->topTrainersSince(Carbon::now()->subDay()),
                'week' => $this->tasks->topTrainersSince(Carbon::now()->subWeek()),
                'month' => $this->tasks->topTrainersSince(Carbon::now()->subMonth()),
            ],
            'stats' => [
                'users' => '1 200+',
                'trainers' => '80+',
                'solutions' => '15 000+',
                'discussions' => '3 400+',
            ],
        ]);
    }
}