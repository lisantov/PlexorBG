<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentaryRequest;
use App\Models\Task;
use App\Services\CommentaryService;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;

class CommentaryController extends Controller
{
    public function __construct(
        private readonly CommentaryService $comments,
        private readonly LikeService $likes,
    ) {}

    /**
     * Добавляет комментарий к тренажёру.
     */
    public function store(CommentaryRequest $request, Task $task): RedirectResponse
    {
        $this->likes->ensureTaskIsApproved($task);

        $this->comments->store(
            $task,
            $request->user(),
            $request->string('content')->toString(),
            $request->filled('parent_id') ? $request->string('parent_id')->toString() : null,
        );

        return to_route('tasks.show', [
            'task' => $task,
            'tab' => 'comments',
        ]);
    }
}