<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait SearchableByTitle
{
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
