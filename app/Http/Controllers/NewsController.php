<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Services\CommentaryService;
use App\Services\NewsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function __construct(
        private readonly NewsService $news,
        private readonly CommentaryService $comments,
    ) {}

    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $search = $request->string('search')->toString();

        return Inertia::render('news/Index', $this->news->listForIndex($sort, $search, $request->user()));
    }

    public function show(Request $request, News $news): Response
    {
        $this->news->ensurePubliclyVisible($news, $request->user());

        return Inertia::render('news/Show', $this->news->showPayload($news, $request->user(), $this->comments));
    }
}
