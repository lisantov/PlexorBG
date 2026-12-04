<?php

namespace App\Actions\News;

use App\Models\News;
use App\Models\User;
use App\Services\News\NewsImageService;
use Illuminate\Http\UploadedFile;

class CreateNews
{
    public function __construct(private readonly NewsImageService $images) {}

    public function execute(User $author, string $title, string $content, ?UploadedFile $image): News
    {
        $imagePath = $image ? $this->images->store($image) : null;

        try {
            $news = new News([
                'author_id' => $author->id,
                'title' => $title,
                'content' => $content,
                'image_path' => $imagePath,
            ]);

            if (! $news->save()) {
                throw new \RuntimeException('Unable to create news.');
            }
        } catch (\Throwable $exception) {
            $this->images->delete($imagePath);

            throw $exception;
        }

        return $news;
    }
}
