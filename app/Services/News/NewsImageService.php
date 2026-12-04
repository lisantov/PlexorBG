<?php

namespace App\Services\News;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class NewsImageService
{
    public function store(UploadedFile $file): string
    {
        $path = $file->store('news', 'public');

        if ($path === false) {
            throw new \RuntimeException('Unable to store news image.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
