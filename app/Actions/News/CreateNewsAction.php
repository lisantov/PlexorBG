<?php

namespace App\Actions\News;

use App\Enums\NewsStatus;
use App\Models\News;
use App\Models\User;
use App\Services\NewsService;
use Illuminate\Http\UploadedFile;

class CreateNewsAction
{
    public function __construct(private readonly NewsService $news) {}

    /**
     * Создаёт новость с опциональным изображением.
     */
    public function execute(
        User $author,
        string $title,
        string $content,
        ?UploadedFile $image,
        NewsStatus $status = NewsStatus::PUBLISHED,
    ): News {
        $imagePath = $image ? $this->news->storeImage($image) : null;

        try {
            $news = new News([
                'author_id' => $author->id,
                'title' => $title,
                'content' => $content,
                'image_path' => $imagePath,
                'status' => $status,
            ]);

            if (! $news->save()) {
                throw new \RuntimeException('Unable to create news.');
            }
        } catch (\Throwable $exception) {
            $this->news->deleteImage($imagePath);

            throw $exception;
        }

        return $news;
    }
}