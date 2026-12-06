<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait SearchableByTitle
{
    /**
     * Фильтрует записи по подстроке в названии (MySQL, collation case-insensitive).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereTitleContains(Builder $query, string $search): Builder
    {
        $search = trim($search);

        if ($search === '') {
            return $query;
        }

        $pattern = '%'.addcslashes($search, '%_\\').'%';

        return $query->where('title', 'like', $pattern);
    }
}