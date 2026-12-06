<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Table(key: 'id', keyType: 'string', incrementing: false)]
#[Fillable(['role_id', 'login', 'email', 'password_hash', 'is_blocked'])]
#[Hidden(['password_hash', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * Роль пользователя в системе.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Полиморфные заявки, связанные с пользователем.
     *
     * @return MorphMany<Request, $this>
     */
    public function requests(): MorphMany
    {
        return $this->morphMany(Request::class, 'object');
    }

    /**
     * Решения пользователя, опубликованные на платформе.
     *
     * @return HasMany<Solution, $this>
     */
    public function solutions(): HasMany
    {
        return $this->hasMany(Solution::class, 'user_id');
    }

    /**
     * Проверяет, имеет ли пользователь роль администратора.
     */
    public function isAdmin(): bool
    {
        $this->loadMissing('role');

        return $this->role?->name === 'Admin';
    }

    /**
     * Проверяет, имеет ли пользователь роль модератора.
     */
    public function isModerator(): bool
    {
        $this->loadMissing('role');

        return $this->role?->name === 'Moderator';
    }

    /**
     * Может ли пользователь рассматривать заявки на тренажёры.
     */
    public function canModerateTrainerApplications(): bool
    {
        return $this->isAdmin() || $this->isModerator();
    }

    /**
     * Возвращает имя колонки с хешем пароля для Laravel Auth.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * Приведение типов атрибутов пользователя.
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_blocked' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
