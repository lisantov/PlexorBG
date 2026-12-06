<?php

namespace App\Services;

readonly class SolutionVerificationResult
{
    /**
     * @param  list<array{name: string, status: string, message: string|null}>  $tests
     */
    public function __construct(
        public bool $passed,
        public array $tests,
        public ?string $summary,
        public ?string $rawLog,
        public bool $isRunnerError = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toReportArray(): array
    {
        return [
            'passed' => $this->passed,
            'summary' => $this->summary,
            'tests' => $this->tests,
            'raw_log' => $this->rawLog,
        ];
    }

    public static function fromParsed(array $parsed, ?string $rawLog): self
    {
        $summary = isset($parsed['summary']) ? (string) $parsed['summary'] : null;
        $tests = is_array($parsed['tests'] ?? null) ? $parsed['tests'] : [];

        $genericSummaries = [
            'Прогон тестов завершился с ошибкой.',
            'Не удалось получить отчёт Vitest — см. блок «Подробности запуска».',
        ];

        if (
            ($summary === null || in_array($summary, $genericSummaries, true))
            && $rawLog !== null
            && trim($rawLog) !== ''
        ) {
            $line = strtok($rawLog, "\n") ?: $rawLog;
            $summary = strlen($line) > 400 ? substr($line, 0, 400).'…' : $line;
        }

        return new self(
            (bool) ($parsed['passed'] ?? false),
            $tests,
            $summary,
            $rawLog !== null && strlen($rawLog) > 8000 ? substr($rawLog, 0, 8000).'…' : $rawLog,
        );
    }

    public static function error(string $message): self
    {
        return new self(false, [], $message, $message, isRunnerError: true);
    }
}