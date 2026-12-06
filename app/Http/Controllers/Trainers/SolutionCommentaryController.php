<?php

namespace App\Http\Controllers\Trainers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSolutionCommentaryRequest;
use App\Models\Solution;
use App\Services\CommentaryService;
use App\Services\LikeService;
use Illuminate\Http\RedirectResponse;

class SolutionCommentaryController extends Controller
{
    public function __construct(
        private readonly CommentaryService $comments,
        private readonly LikeService $likes,
    ) {}

    /**
     * Добавляет комментарий к решению.
     */
    public function store(StoreSolutionCommentaryRequest $request, Solution $solution): RedirectResponse
    {
        $this->likes->ensureSolutionIsPublic($solution);

        $this->comments->store(
            $solution,
            $request->user(),
            $request->string('content')->toString(),
            $request->filled('parent_id') ? $request->string('parent_id')->toString() : null,
        );

        return back();
    }
}