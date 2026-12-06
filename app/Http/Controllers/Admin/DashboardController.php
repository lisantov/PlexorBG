<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NewsService;
use App\Services\TaskService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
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

    public function index(): RedirectResponse
    {
        return redirect()->route('admin.news.index');
    }

    public function news(Request $request): Response
    {
        $newsStatus = $request->string('news_status')->toString();
        $newsStatusFilter = $this->news->parseAdminStatusFilter($newsStatus);
        $newsSearch = $request->string('news_search')->toString();
        $newsSort = $request->string('news_sort')->toString();

        return Inertia::render('admin/news/Index', [
            'news_status' => $newsStatus === '' ? 'all' : $newsStatus,
            'news_search' => $newsSearch,
            'news_sort' => in_array($newsSort, ['latest', 'likes'], true) ? $newsSort : 'latest',
            'news' => $this->news->listForAdmin($newsStatusFilter, $newsSearch, $newsSort),
        ]);
    }

    public function tasks(Request $request): Response
    {
        $taskStatus = $request->string('task_status')->toString();
        $taskStatusFilter = $this->tasks->parseAdminStatusFilter($taskStatus);

        return Inertia::render('admin/tasks/Index', [
            'task_status' => $taskStatus === '' ? 'all' : $taskStatus,
            'tasks' => $this->tasks->listForAdmin($taskStatusFilter),
        ]);
    }

    public function applications(): Response
    {
        return Inertia::render('admin/applications/Index', [
            'taskApplications' => $this->tasks->listPendingApplicationsForAdmin(),
        ]);
    }

    public function users(Request $request): Response
    {
        $userSearch = $request->string('user_search')->toString();
        $userSort = $request->string('user_sort')->toString();
        $userRole = $request->string('user_role')->toString();
        $userBlocked = $request->string('user_blocked')->toString();

        return Inertia::render('admin/users/Index', [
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