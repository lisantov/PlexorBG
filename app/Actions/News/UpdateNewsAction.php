<?php

namespace App\Actions\News;

use App\Models\News;
use App\Services\NewsService;
use Illuminate\Http\UploadedFile;

class UpdateNewsAction
{
    public function __construct(private readonly NewsService $news) {}

    /**
     * Обновляет новость и при необходимости заменяет изображение.
     */
    public function execute(News $news, string $title, string $content, ?UploadedFile $image, bool $removeImage): void
    {
        $data = [
            'title' => $title,
            'content' => $content,
        ];

        $oldImagePath = $news->image_path;
        $newImagePath = null;

        if ($removeImage) {
            $data['image_path'] = null;
        } elseif ($image) {
            $newImagePath = $this->news->storeImage($image);
            $data['image_path'] = $newImagePath;
        }

        try {
            if (! $news->update($data)) {
                throw new \RuntimeException('Unable to update news.');
            }
        } catch (\Throwable $exception) {
            $this->news->deleteImage($newImagePath);

            throw $exception;
        }

        if (array_key_exists('image_path', $data) && $oldImagePath !== $data['image_path']) {
            $this->news->deleteImage($oldImagePath);
        }
    }
}