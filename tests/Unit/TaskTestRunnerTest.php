<?php

namespace Tests\Unit;

use App\Services\TaskTestRunner;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskTestRunnerTest extends TestCase
{
    public function test_reference_passes_generated_vitest_fixture(): void
    {
        $result = (new TaskTestRunner)->runReferenceAgainstTests(
            TaskTestFixtures::assembledReference(),
            TaskTestFixtures::VITEST_JS,
        );

        $this->assertTrue($result->passed, $result->error ?? '');
    }

    public function test_runner_reports_failure_for_wrong_tests(): void
    {
        $badTests = <<<'TS'
import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';

describe('solve', () => {
    it('fails on purpose', () => {
        expect(solve(1)).toBe(99);
    });
});
TS;

        $result = (new TaskTestRunner)->runReferenceAgainstTests(
            TaskTestFixtures::assembledReference(),
            $badTests,
        );

        $this->assertFalse($result->passed);
        $this->assertNotNull($result->error);
    }
}