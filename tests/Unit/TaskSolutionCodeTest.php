<?php

namespace Tests\Unit;

use App\Support\TaskSolutionCode;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskSolutionCodeTest extends TestCase
{
    public function test_assemble_and_normalize_body_round_trip(): void
    {
        $assembled = TaskSolutionCode::assemble('a, b', 'return a + b;');

        $this->assertSame('return a + b;', TaskSolutionCode::normalizeBody($assembled, 'a, b'));
    }

    public function test_normalize_body_from_legacy_full_export(): void
    {
        $body = TaskSolutionCode::normalizeBody(TaskTestFixtures::assembledReference(), 'input');

        $this->assertSame(TaskTestFixtures::REFERENCE_BODY, $body);
    }
}