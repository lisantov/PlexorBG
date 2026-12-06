<?php

namespace App\Http\Controllers\Admin;

use App\Actions\News\ArchiveNewsAction;
use App\Actions\News\CreateNewsAction;
use App\Actions\News\UpdateNewsAction;
use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Http\Requests\Admin\UpdateNewsRequest;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('admin/news/Create');
    }

    public function store(NewsRequest $request, CreateNewsAction $createNews): RedirectResponse
    {
        $status = NewsStatus::tryFrom($request->string('status')->toString()) ?? NewsStatus::PUBLISHED;

        $createNews->execute(
            $request->user(),
            $request->string('title')->toString(),
            $request->string('content')->toString(),
            $request->file('image'),
            $status,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость опубликована.',
        ]);

        return to_route('admin.news.index');
    }

    public function edit(News $news): Response
    {
        return Inertia::render('admin/news/Edit', [
            'news' => [
                'id' => $news->id,
                'title' => $news->title,
                'content' => $news->content,
                'image_url' => $news->imageUrl(),
                'status' => $news->status()->value,
            ],
        ]);
    }

    public function update(UpdateNewsRequest $request, UpdateNewsAction $updateNews, News $news): RedirectResponse
    {
        $status = $request->filled('status')
            ? NewsStatus::tryFrom($request->string('status')->toString())
            : null;

        $updateNews->execute(
            $news,
            $request->string('title')->toString(),
            $request->string('content')->toString(),
            $request->file('image'),
            $request->boolean('remove_image'),
            $status,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость обновлена.',
        ]);

        return to_route('admin.news.index');
    }

    public function destroy(News $news, ArchiveNewsAction $archiveNews): RedirectResponse
    {
        $archiveNews->execute($news);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость архивирована.',
        ]);

        return to_route('admin.news.index');
    }
}
