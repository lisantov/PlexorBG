<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class TitleSearch
{
    /**
     * Добавляет SQL-фильтр по заголовку (кроме SQLite в тестах).
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     */
    public static function applySql(Builder $query, string $search, string $column = 'title'): void
    {
        $search = trim($search);
        if ($search === '' || DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        $query->whereRaw(
            'LOWER('.$column.') LIKE ?',
            ['%'.mb_strtolower($search, 'UTF-8').'%']
        );
    }

    /**
     * Фильтрует коллекцию по заголовку в памяти для SQLite.
     *
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $items
     * @return Collection<int, TModel>
     */
    public static function filterCollection(
        Collection $items,
        string $search,
        string $attribute = 'title',
    ): Collection {
        $search = trim($search);
        if ($search === '' || DB::connection()->getDriverName() !== 'sqlite') {
            return $items;
        }

        $filtered = [];
        foreach ($items as $model) {
            $title = $model->{$attribute};
            if (is_string($title) && mb_stripos($title, $search, 0, 'UTF-8') !== false) {
                $filtered[] = $model;
            }
        }

        return collect($filtered);
    }
}
