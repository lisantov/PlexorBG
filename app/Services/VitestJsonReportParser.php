<?php

namespace App\Services;

final class VitestJsonReportParser
{
    /**
     * @return array{passed: bool, tests: list<array{name: string, status: string, message: string|null}>, summary: string|null}
     */
    public static function parse(?string $json, string $fallbackOutput = ''): array
    {
        if ($json !== null && trim($json) !== '') {
            try {
                $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                return self::failureFromText($fallbackOutput !== '' ? $fallbackOutput : 'Не удалось разобрать отчёт Vitest.');
            }

            return self::fromVitestReport($data, $fallbackOutput);
        }

        return self::failureFromText(self::stripAnsi($fallbackOutput));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{passed: bool, tests: list<array{name: string, status: string, message: string|null}>, summary: string|null}
     */
    private static function fromVitestReport(array $data, string $fallbackOutput): array
    {
        $tests = [];
        $failed = 0;

        foreach ($data['testResults'] ?? [] as $fileResult) {
            if (! is_array($fileResult)) {
                continue;
            }

            $assertions = $fileResult['assertionResults'] ?? [];

            if ($assertions === [] && is_array($fileResult)) {
                $fileStatus = strtolower((string) ($fileResult['status'] ?? ''));

                if ($fileStatus !== '' && $fileStatus !== 'passed') {
                    $fileMessage = isset($fileResult['message']) ? (string) $fileResult['message'] : null;

                    if ($fileMessage === '' && $fallbackOutput !== '') {
                        $fileMessage = self::stripAnsi($fallbackOutput);
                    }

                    $tests[] = [
                        'name' => basename((string) ($fileResult['name'] ?? 'solution.test.ts')),
                        'status' => $fileStatus,
                        'message' => $fileMessage !== null && $fileMessage !== ''
                            ? self::stripAnsi($fileMessage)
                            : null,
                    ];
                    $failed++;

                    continue;
                }
            }

            foreach ($assertions as $assertion) {
                if (! is_array($assertion)) {
                    continue;
                }

                $status = strtolower((string) ($assertion['status'] ?? 'unknown'));
                $name = (string) ($assertion['fullName'] ?? $assertion['title'] ?? 'test');

                $message = null;
                if (isset($assertion['failureMessages']) && is_array($assertion['failureMessages']) && $assertion['failureMessages'] !== []) {
                    $message = self::stripAnsi(implode("\n", array_map(strval(...), $assertion['failureMessages'])));
                }

                if ($status !== 'passed') {
                    $failed++;
                }

                $tests[] = [
                    'name' => $name,
                    'status' => $status,
                    'message' => $message,
                ];
            }
        }

        if ($tests === []) {
            if (isset($data['numTotalTests']) && (int) $data['numTotalTests'] === 0) {
                return self::failureFromText(
                    'Тесты не запустились (пустой sandbox). Убедитесь, что в queue задан TASK_TEST_HOST_PROJECT_ROOT — путь к репозиторию на хосте.',
                );
            }

            if ($fallbackOutput !== '') {
                return self::failureFromText(self::humanizeFallback($fallbackOutput));
            }

            return self::failureFromText('Прогон завершился без результатов тестов.');
        }

        $success = $failed === 0;

        if (isset($data['success']) && $data['success'] === false) {
            $success = false;
        }

        $summary = null;

        if (! $success) {
            $summary = sprintf('Не пройдено тестов: %d из %d', $failed, count($tests));
            $firstMessage = self::firstFailureMessage($tests);

            if ($firstMessage !== null) {
                $summary .= '. '.$firstMessage;
            }
        }

        return [
            'passed' => $success,
            'tests' => $tests,
            'summary' => $summary,
        ];
    }

    /**
     * @param  list<array{name: string, status: string, message: string|null}>  $tests
     */
    private static function firstFailureMessage(array $tests): ?string
    {
        foreach ($tests as $test) {
            if (($test['status'] ?? '') === 'passed') {
                continue;
            }

            $message = trim((string) ($test['message'] ?? ''));

            if ($message === '') {
                continue;
            }

            if (strlen($message) > 280) {
                $message = substr($message, 0, 280).'…';
            }

            return $message;
        }

        return null;
    }

    /**
     * @return array{passed: bool, tests: list<array{name: string, status: string, message: string|null}>, summary: string|null}
     */
    private static function failureFromText(string $text): array
    {
        return [
            'passed' => false,
            'tests' => [],
            'summary' => $text !== '' ? $text : 'Не удалось получить отчёт Vitest — см. блок «Подробности запуска».',
        ];
    }

    private static function stripAnsi(string $text): string
    {
        return preg_replace('/\x1b\[[0-9;]*m/', '', $text) ?? $text;
    }

    private static function humanizeFallback(string $text): string
    {
        $text = self::stripAnsi($text);

        if (strlen($text) > 2000) {
            $text = substr($text, 0, 2000).'…';
        }

        if (str_starts_with(trim($text), '{')) {
            return 'Автотесты завершились с ошибкой. Ниже список тестов и подробности запуска.';
        }

        return $text;
    }
}