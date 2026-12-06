<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NewsService;
use App\Services\TaskService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly NewsService $news,
        private readonly TaskService $tasks,
        private readonly UserService $users,
    ) {}

    /**
     * Отображает админ-панель с вкладками управления.
     */
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();
        if (! in_array($tab, ['news', 'trainers', 'applications', 'users'], true)) {
            $tab = 'news';
        }

        $newsStatus = $request->string('news_status')->toString();
        $newsStatusFilter = $this->news->parseAdminStatusFilter($newsStatus);
        $newsSearch = $request->string('news_search')->toString();
        $newsSort = $request->string('news_sort')->toString();

        $trainerStatus = $request->string('trainer_status')->toString();
        $trainerStatusFilter = $this->tasks->parseAdminStatusFilter($trainerStatus);

        $userSearch = $request->string('user_search')->toString();
        $userSort = $request->string('user_sort')->toString();
        $userRole = $request->string('user_role')->toString();
        $userBlocked = $request->string('user_blocked')->toString();

        return Inertia::render('admin/Index', [
            'tab' => $tab,
            'news_status' => $newsStatus === '' ? 'all' : $newsStatus,
            'news_search' => $newsSearch,
            'news_sort' => in_array($newsSort, ['latest', 'likes'], true) ? $newsSort : 'latest',
            'news' => $this->news->listForAdmin($newsStatusFilter, $newsSearch, $newsSort),
            'trainer_status' => $trainerStatus === '' ? 'all' : $trainerStatus,
            'trainers' => $this->tasks->listForAdmin($trainerStatusFilter),
            'trainerApplications' => $this->tasks->listPendingApplicationsForAdmin(),
            'user_search' => $userSearch,
            'user_sort' => $userSort === 'login' ? 'login' : 'latest',
            'user_role' => $userRole === '' ? 'all' : $userRole,
            'user_blocked' => $userBlocked === '' ? 'all' : $userBlocked,
            'users' => $this->users->listForAdmin(
                $userSearch,
                $userSort,
                $userRole,
                $this->users->parseBlockedFilter($userBlocked),
            ),
        ]);
    }
}