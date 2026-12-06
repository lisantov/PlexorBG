<?php

namespace Tests\Support;

use App\Support\TaskSolutionCode;

final class TaskTestFixtures
{
    public const REFERENCE_BODY = 'return input + 1;';

    public const FUNCTION_PARAMETERS = 'input';

    public const REFERENCE_JS = self::REFERENCE_BODY;

    public const VITEST_JS = <<<'TS'
import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';

describe('solve', () => {
    it('increments', () => {
        expect(solve(1)).toBe(2);
    });

    it('handles zero', () => {
        expect(solve(0)).toBe(1);
    });
});
TS;

    public static function assembledReference(): string
    {
        return TaskSolutionCode::assemble(self::FUNCTION_PARAMETERS, self::REFERENCE_BODY);
    }

    /**
     * @return array<string, mixed>
     */
    public static function publishedTaskTestAttributes(): array
    {
        return [
            'function_parameters' => self::FUNCTION_PARAMETERS,
            'reference_code' => self::REFERENCE_BODY,
            'automated_test_code' => self::VITEST_JS,
            'test_generation_status' => 'succeeded',
            'test_generation_error' => null,
            'tests_generated_at' => now(),
        ];
    }
}