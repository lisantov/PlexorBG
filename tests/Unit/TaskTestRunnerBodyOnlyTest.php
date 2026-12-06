<?php

namespace Tests\Unit;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskTestRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskTestRunnerBodyOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_run_for_task_wraps_body_only_reference(): void
    {
        $task = Task::query()->create([
            'user_id' => User::factory()->create()->id,
            'title' => 'T',
            'description' => 'D',
            'content' => 'C',
            'function_parameters' => 'a, b',
            'reference_code' => 'return a + b;',
            'answer' => '3',
            'status' => TaskStatus::CREATED,
        ]);

        $tests = <<<'TS'
import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';

describe('solve', () => {
    it('adds two numbers', () => {
        expect(solve(1, 2)).toBe(3);
    });
});
TS;

        $result = (new TaskTestRunner)->runForTask($task, $tests);

        $this->assertTrue($result->passed, $result->error ?? '');
    }
}