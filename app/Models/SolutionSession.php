<?php

namespace App\Models;

use App\Enums\SolutionSessionStatus;
use App\Enums\SolutionVerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(key: 'id', keyType: 'string', incrementing: false)]
#[Fillable([
    'user_id',
    'task_id',
    'status',
    'payload',
    'verification_status',
    'verification_report',
    'verification_checked_at',
])]
class SolutionSession extends Model
{
    use HasUuids;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * @return HasMany<Solution, $this>
     */
    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class, 'session_id');
    }

    public function status(): SolutionSessionStatus
    {
        $status = $this->getAttribute('status');

        if (! $status instanceof SolutionSessionStatus) {
            throw new \UnexpectedValueException('Solution session status must be a SolutionSessionStatus value.');
        }

        return $status;
    }

    public function verificationStatus(): SolutionVerificationStatus
    {
        $status = $this->getAttribute('verification_status');

        if ($status instanceof SolutionVerificationStatus) {
            return $status;
        }

        if ($status === null || $status === '') {
            return SolutionVerificationStatus::None;
        }

        return SolutionVerificationStatus::from((string) $status);
    }

    protected function casts(): array
    {
        return [
            'status' => SolutionSessionStatus::class,
            'verification_status' => SolutionVerificationStatus::class,
            'verification_report' => 'array',
            'verification_checked_at' => 'immutable_datetime',
        ];
    }
}
