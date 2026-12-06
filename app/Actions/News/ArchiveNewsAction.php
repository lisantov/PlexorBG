<?php

namespace App\Actions\News;

use App\Enums\NewsStatus;
use App\Models\News;

class ArchiveNewsAction
{
    /**
     * Переводит новость в архив вместо физического удаления.
     */
    public function execute(News $news): void
    {
        $news->update(['status' => NewsStatus::ARCHIVED]);
    }
}