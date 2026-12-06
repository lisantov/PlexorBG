<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationStatus;
use App\Models\Concerns\Likeable;
use App\Models\Concerns\SearchableByTitle;
use App\Support\TaskSolutionCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use UnexpectedValueException;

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

    public function requests(): MorphMany
    {
        return $this->morphMany(Request::class, 'object');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class);
    }

    public function solutionSessions(): HasMany
    {
        return $this->hasMany(SolutionSession::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Commentary::class, 'commentable');
    }

    public function status(): TaskStatus
    {
        $status = $this->getAttribute('status');

        if (! $status instanceof TaskStatus) {
            throw new UnexpectedValueException('Task status must be a TaskStatus value.');
        }

        return $status;
    }

    public function testGenerationStatus(): TaskTestGenerationStatus
    {
        $status = $this->getAttribute('test_generation_status');

        if (! $status instanceof TaskTestGenerationStatus) {
            throw new UnexpectedValueException('Task test generation status must be a TaskTestGenerationStatus value.');
        }

        return $status;
    }

    public function isTestGenerationPending(): bool
    {
        return $this->testGenerationStatus() === TaskTestGenerationStatus::Pending;
    }

    public function functionParameters(): string
    {
        $value = $this->getAttribute('function_parameters');

        return TaskSolutionCode::normalizeParameters(is_string($value) ? $value : null);
    }

    public function referenceBody(): string
    {
        return TaskSolutionCode::normalizeBody(
            (string) ($this->reference_code ?? ''),
            $this->functionParameters(),
        );
    }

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
