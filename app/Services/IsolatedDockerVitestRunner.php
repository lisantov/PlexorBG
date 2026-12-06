<?php

namespace App\Services;

use App\Models\Task;
use App\Services\Contracts\SolutionVerificationRunner;
use App\Support\TaskSolutionCode;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class IsolatedDockerVitestRunner implements SolutionVerificationRunner
{
    public function verify(Task $task, string $solutionBody): SolutionVerificationResult
    {
        $testCode = trim((string) $task->automated_test_code);

        if ($testCode === '') {
            return SolutionVerificationResult::error('Автотесты для тренажёра не готовы.');
        }

        $module = TaskSolutionCode::assemble($task->functionParameters(), $solutionBody);
        $sandbox = null;

        try {
            $sandbox = TaskTestSandbox::create($module, $testCode);

            $docker = (string) config('task_tests.isolated_runner.docker_binary');
            $image = (string) config('task_tests.isolated_runner.image');
            $timeout = (int) config('task_tests.isolated_runner.process_timeout');

            $mountSource = TaskTestSandbox::dockerBindMountPath($sandbox);

            $command = [
                $docker, 'run', '--rm',
                '--network', 'none',
                '--memory', (string) config('task_tests.isolated_runner.memory'),
                '--cpus', (string) config('task_tests.isolated_runner.cpus'),
                '--pids-limit', (string) config('task_tests.isolated_runner.pids_limit'),
                '-v', $mountSource.':/work',
                '-w', '/work',
                '--entrypoint', '',
                $image,
                'sh', '-c',
                'vitest run solution.test.ts --config /opt/runner/vitest-isolated.config.mjs '
                .'--reporter=json --outputFile=/work/results.json '
                .'> /work/vitest.stdout 2> /work/vitest.stderr; '
                .'ec=$?; echo "$ec" > /work/vitest.exit; '
                .'chmod -R a+rwX /work 2>/dev/null || true; '
                .'exit 0',
            ];

            $process = new Process($command, base_path(), null, null, $timeout);
            $process->run();

            $artifacts = self::collectRunArtifacts($sandbox, $mountSource, $process);

            $parsed = VitestJsonReportParser::parse(
                $artifacts['json'],
                $artifacts['log'] ?? '',
            );

            return SolutionVerificationResult::fromParsed($parsed, $artifacts['log']);
        } catch (ProcessTimedOutException) {
            return SolutionVerificationResult::error('Превышено время ожидания изолированного прогона.');
        } catch (Throwable $exception) {
            return SolutionVerificationResult::error($exception->getMessage());
        } finally {
            if ($sandbox !== null) {
                TaskTestSandbox::delete($sandbox);
            }
        }
    }

    /**
     * @return array{json: ?string, log: ?string}
     */
    private static function collectRunArtifacts(string $sandbox, string $mountSource, Process $process): array
    {
        $stdout = self::readSandboxFile($sandbox.'/vitest.stdout');
        $stderr = self::readSandboxFile($sandbox.'/vitest.stderr');
        $exitCode = self::readSandboxFile($sandbox.'/vitest.exit');
        $json = self::readSandboxFile($sandbox.'/results.json');
        $dockerLog = trim($process->getErrorOutput()."\n".$process->getOutput());

        $logParts = [];

        if ($exitCode !== null && $exitCode !== '') {
            $logParts[] = 'Код выхода Vitest: '.$exitCode;
        }

        if ($stderr !== null && trim($stderr) !== '') {
            $logParts[] = 'Вывод Vitest (stderr):'."\n".(self::trimProcessLog($stderr, '') ?? $stderr);
        }

        if ($stdout !== null && trim($stdout) !== '') {
            $trimmed = self::trimProcessLog('', $stdout);
            if ($trimmed !== null) {
                $logParts[] = "Вывод Vitest (stdout):\n".$trimmed;
            }
        }

        if ($dockerLog !== '') {
            $logParts[] = "Docker:\n".$dockerLog;
        }

        if ($json === null || trim($json) === '') {
            $logParts[] = 'Файл results.json не найден или пуст после прогона.';
            $logParts[] = 'Путь sandbox на хосте: '.$mountSource;
            $logParts[] = 'Проверьте TASK_TEST_HOST_PROJECT_ROOT и образ plexor-task-test-runner.';
        }

        $log = trim(implode("\n\n", $logParts));

        return [
            'json' => $json !== null && trim($json) !== '' ? $json : null,
            'log' => $log !== '' ? $log : null,
        ];
    }

    private static function readSandboxFile(string $path): ?string
    {
        if (! File::exists($path)) {
            return null;
        }

        return File::get($path);
    }

    private static function trimProcessLog(?string $stderr, ?string $stdout): ?string
    {
        $lines = [];

        foreach (array_filter([$stderr ?? '', $stdout ?? ''], static fn (string $chunk): bool => $chunk !== '') as $chunk) {
            foreach (explode("\n", $chunk) as $line) {
                $line = trim($line);

                if ($line === '' || str_contains($line, 'JSON report written to')) {
                    continue;
                }

                if (str_starts_with($line, '{') && str_ends_with($line, '}')) {
                    continue;
                }

                $lines[] = $line;
            }
        }

        $text = trim(implode("\n", $lines));

        return $text !== '' ? $text : null;
    }
}
