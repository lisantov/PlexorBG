<?php

namespace App\Http\Controllers\Admin;

use App\Actions\News\CreateNews;
use App\Actions\News\UpdateNews;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsRequest;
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

    public function store(StoreNewsRequest $request, CreateNews $createNews): RedirectResponse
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

    public function update(UpdateNewsRequest $request, UpdateNews $updateNews, News $news): RedirectResponse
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

    public function destroy(News $news): RedirectResponse
    {
        $news->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Новость удалена.',
        ]);

        return to_route('admin.index', ['tab' => 'news']);
    }
}
