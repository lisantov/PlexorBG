<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationStatus;
use App\Support\TaskSolutionCode;
use App\Models\Concerns\Likeable;
use App\Models\Concerns\SearchableByTitle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use UnexpectedValueException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Table(key: 'id', keyType: 'string', incrementing: false)]
#[Fillable([
    'user_id',
    'title',
    'description',
    'content',
    'reference_code',
    'function_parameters',
    'sample_input',
    'answer',
    'status',
    'automated_test_code',
    'test_generation_status',
    'test_generation_error',
    'tests_generated_at',
])]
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
            throw new UnexpectedValueException('Task status must be a TaskStatus value.');
        }

        return $status;
    }

    /**
     * Статус генерации автотестов.
     */
    public function testGenerationStatus(): TaskTestGenerationStatus
    {
        $status = $this->getAttribute('test_generation_status');

        if (! $status instanceof TaskTestGenerationStatus) {
            throw new UnexpectedValueException('Task test generation status must be a TaskTestGenerationStatus value.');
        }

        return $status;
    }

    /**
     * Идёт ли асинхронная генерация автотестов.
     */
    public function isTestGenerationPending(): bool
    {
        return $this->testGenerationStatus() === TaskTestGenerationStatus::Pending;
    }

    /**
     * Список параметров функции solve для сигнатуры.
     */
    public function functionParameters(): string
    {
        $value = $this->getAttribute('function_parameters');

        return TaskSolutionCode::normalizeParameters(is_string($value) ? $value : null);
    }

    /**
     * Тело эталонного решения (без export function).
     */
    public function referenceBody(): string
    {
        return TaskSolutionCode::normalizeBody(
            (string) ($this->reference_code ?? ''),
            $this->functionParameters(),
        );
    }

    /**
     * Полный ES-модуль эталона для Vitest.
     */
    public function assembledReferenceCode(): string
    {
        $body = $this->referenceBody();

        if ($body === '') {
            return '';
        }

        return TaskSolutionCode::assemble($this->functionParameters(), $body);
    }

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'test_generation_status' => TaskTestGenerationStatus::class,
            'tests_generated_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
