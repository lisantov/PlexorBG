<?php

namespace App\Http\Controllers\Admin;

use App\Actions\News\CreateNewsAction;
use App\Actions\News\DeleteNewsAction;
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
        $createNews->execute(
            $request->user(),
            $request->string('title')->toString(),
            $request->string('content')->toString(),
            $request->file('image'),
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
            ],
        ]);
    }

    /**
     * Сохраняет изменения новости.
     */
    public function update(UpdateNewsRequest $request, UpdateNewsAction $updateNews, News $news): RedirectResponse
    {
        $updateNews->execute(
            $news,
            $request->string('title')->toString(),
            $request->string('content')->toString(),
            $request->file('image'),
            $request->boolean('remove_image'),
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
    public function destroy(News $news, DeleteNewsAction $deleteNews): RedirectResponse
    {
        $deleteNews->execute($news);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость удалена.',
        ]);

        return to_route('admin.index', ['tab' => 'news']);
    }
}