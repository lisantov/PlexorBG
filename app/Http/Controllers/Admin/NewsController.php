<?php

namespace App\Http\Controllers\Admin;

use App\Actions\News\CreateNewsAction;
use App\Enums\NewsStatus;
use App\Actions\News\ArchiveNewsAction;
use App\Actions\News\UpdateNewsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsRequest;
use App\Http\Requests\Admin\UpdateNewsRequest;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    /**
     * Форма создания новости в админ-панели.
     */
    public function create(): Response
    {
        return Inertia::render('admin/news/Create');
    }

    /**
     * Публикует новую новость.
     */
    public function store(StoreNewsRequest $request, CreateNewsAction $createNews): RedirectResponse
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

        return to_route('admin.index', ['tab' => 'news']);
    }

    /**
     * Форма редактирования новости.
     */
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

    /**
     * Сохраняет изменения новости.
     */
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

        return to_route('admin.index', ['tab' => 'news']);
    }

    /**
     * Удаляет новость.
     */
    public function destroy(News $news, ArchiveNewsAction $archiveNews): RedirectResponse
    {
        $archiveNews->execute($news);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость архивирована.',
        ]);

        return to_route('admin.index', ['tab' => 'news']);
    }
}