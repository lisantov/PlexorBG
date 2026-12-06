<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Models\Concerns\Likeable;
use App\Models\Concerns\SearchableByTitle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table(key: 'id', keyType: 'string', incrementing: false)]
#[Fillable(['user_id', 'title', 'description', 'content', 'reference_code', 'answer', 'status'])]
class Task extends Model
{
    use HasUuids;
    use Likeable;
    use SearchableByTitle;

    /**
     * Заявки, привязанные к тренажёру.
     *
     * @return MorphMany<Request, $this>
     */
    public function requests(): MorphMany
    {
        return $this->morphMany(Request::class, 'object');
    }

    /**
     * Автор тренажёра.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<Solution, $this>
     */
    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class);
    }

    /**
     * @return HasMany<SolutionSession, $this>
     */
    public function solutionSessions(): HasMany
    {
        return $this->hasMany(SolutionSession::class);
    }

    /**
     * @return MorphMany<Commentary, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Commentary::class, 'commentable');
    }

    /**
     * Возвращает статус тренажёра как перечисление.
     */
    public function status(): TaskStatus
    {
        $status = $this->getAttribute('status');

        if (! $status instanceof TaskStatus) {
            throw new \UnexpectedValueException('Task status must be a TaskStatus value.');
        }

        return $status;
    }

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
