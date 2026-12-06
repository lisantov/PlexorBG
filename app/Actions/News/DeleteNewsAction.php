<?php

namespace App\Actions\News;

use App\Models\News;

class DeleteNewsAction
{
    /**
     * Удаляет новость (файл изображения удаляется через событие модели).
     */
    public function execute(News $news): void
    {
        $news->delete();
    }
}