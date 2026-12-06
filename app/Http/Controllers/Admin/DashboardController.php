<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NewsService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly NewsService $news,
        private readonly TaskService $tasks,
    ) {}

    /**
     * Отображает админ-панель с вкладками новостей, тренажёров и заявок.
     */
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();
        if (! in_array($tab, ['news', 'trainers', 'applications'], true)) {
            $tab = 'news';
        }

        $newsStatus = $request->string('news_status')->toString();
        $newsStatusFilter = $this->news->parseAdminStatusFilter($newsStatus);

        $trainerStatus = $request->string('trainer_status')->toString();
        $trainerStatusFilter = $this->tasks->parseAdminStatusFilter($trainerStatus);

        return Inertia::render('admin/Index', [
            'tab' => $tab,
            'news_status' => $newsStatus === '' ? 'all' : $newsStatus,
            'trainer_status' => $trainerStatus === '' ? 'all' : $trainerStatus,
            'news' => $this->news->listForAdmin($newsStatusFilter),
            'trainers' => $this->tasks->listForAdmin($trainerStatusFilter),
            'trainerApplications' => $this->tasks->listPendingApplicationsForAdmin(),
        ]);
    }
}