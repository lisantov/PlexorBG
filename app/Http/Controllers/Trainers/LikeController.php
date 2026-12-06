<?php

namespace App\Http\Controllers\Trainers;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function __construct(private readonly LikeService $likes) {}

    /**
     * Переключает лайк тренажёра.
     */
    public function toggle(Request $request, Task $task): RedirectResponse
    {
        $this->likes->ensureTaskIsApproved($task);
        $this->likes->toggle($task, $request->user());

        return back();
    }
}