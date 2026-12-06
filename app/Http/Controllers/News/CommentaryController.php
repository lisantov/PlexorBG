<?php

namespace App\Http\Controllers\News;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNewsCommentaryRequest;
use App\Models\News;
use App\Services\CommentaryService;
use Illuminate\Http\RedirectResponse;

class CommentaryController extends Controller
{
    public function __construct(private readonly CommentaryService $comments) {}

    /**
     * Добавляет комментарий к новости.
     */
    public function store(StoreNewsCommentaryRequest $request, News $news): RedirectResponse
    {
        $this->comments->store(
            $news,
            $request->user(),
            $request->string('content')->toString(),
            $request->filled('parent_id') ? $request->string('parent_id')->toString() : null,
        );

        return to_route('news.show', $news);
    }
}