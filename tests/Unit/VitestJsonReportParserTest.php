<?php

namespace Tests\Unit;

use App\Services\VitestJsonReportParser;
use PHPUnit\Framework\TestCase;

class VitestJsonReportParserTest extends TestCase
{
    public function test_parses_failed_assertions_with_messages(): void
    {
        $json = json_encode([
            'success' => false,
            'testResults' => [
                [
                    'name' => '/work/solution.test.ts',
                    'status' => 'failed',
                    'assertionResults' => [
                        [
                            'fullName' => 'solve increments',
                            'status' => 'failed',
                            'failureMessages' => ['Expected: 2\nReceived: 3'],
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $parsed = VitestJsonReportParser::parse($json, '');

        $this->assertFalse($parsed['passed']);
        $this->assertSame('solve increments', $parsed['tests'][0]['name']);
        $this->assertStringContainsString('Expected', (string) $parsed['tests'][0]['message']);
    }

    public function test_parses_file_level_failure_without_assertions(): void
    {
        $json = json_encode([
            'success' => false,
            'testResults' => [
                [
                    'name' => '/work/solution.test.ts',
                    'status' => 'failed',
                    'message' => 'SyntaxError: Unexpected token',
                    'assertionResults' => [],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $parsed = VitestJsonReportParser::parse($json, '');

        $this->assertFalse($parsed['passed']);
        $this->assertCount(1, $parsed['tests']);
        $this->assertStringContainsString('SyntaxError', (string) $parsed['tests'][0]['message']);
    }
}