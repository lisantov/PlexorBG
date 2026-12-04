<?php

namespace App\Services\Trainers;

use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class SolutionSessionService
{
    public function findOrCreate(User $user, Task $task): SolutionSession
    {
        $this->ensureSolvable($task);

        $existing = $this->activeSessionQuery($user, $task)->first();

        if ($existing !== null) {
            return $existing;
        }

        return SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
        ]);
    }

    public function submit(User $user, Task $task, string $code): void
    {
        $this->ensureSolvable($task);

        DB::transaction(function () use ($user, $task, $code): void {
            $session = $this->activeSessionFor($user, $task);
            $session->update(['payload' => $code]);

            Solution::query()->create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'session_id' => $session->id,
                'code' => $code,
            ]);
        });
    }

    public function finish(User $user, Task $task, ?string $code): void
    {
        $this->ensureSolvable($task);

        $updates = ['status' => SolutionSessionStatus::FINISHED];
        if ($code !== null) {
            $updates['payload'] = $code;
        }

        $this->activeSessionFor($user, $task)->update($updates);
    }

    public function reset(User $user, Task $task): void
    {
        $this->ensureSolvable($task);

        $this->activeSessionFor($user, $task)->update(['payload' => '']);
    }

    private function ensureSolvable(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            throw (new ModelNotFoundException)->setModel(Task::class, $task->getKey());
        }
    }

    private function activeSessionFor(User $user, Task $task): SolutionSession
    {
        return $this->activeSessionQuery($user, $task)->firstOrFail();
    }

    /**
     * @return Builder<SolutionSession>
     */
    private function activeSessionQuery(User $user, Task $task): Builder
    {
        return SolutionSession::query()
            ->where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->where('status', SolutionSessionStatus::IN_PROGRESS);
    }
}
