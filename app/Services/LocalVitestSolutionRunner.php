<?php

namespace App\Services;

use App\Models\Task;
use App\Services\Contracts\SolutionVerificationRunner;
use App\Support\TaskSolutionCode;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class LocalVitestSolutionRunner implements SolutionVerificationRunner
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
            File::put($sandbox.'/vitest.config.ts', TaskTestSandbox::localVitestConfig());

            $timeout = (int) config('task_tests.runner.process_timeout');
            $npx = (string) config('task_tests.runner.npx_binary');
            $resultsPath = $sandbox.'/results.json';

            $process = new Process(
                [
                    $npx, 'vitest', 'run',
                    '--config', $sandbox.'/vitest.config.ts',
                    '--root', $sandbox,
                    '--reporter=json',
                    '--outputFile', $resultsPath,
                ],
                base_path(),
                null,
                null,
                $timeout,
            );

            $process->run();

            $raw = trim($process->getErrorOutput()."\n".$process->getOutput());
            $json = File::exists($resultsPath) ? File::get($resultsPath) : null;

            $parsed = VitestJsonReportParser::parse($json, $raw);

            return SolutionVerificationResult::fromParsed($parsed, $raw !== '' ? $raw : null);
        } catch (ProcessTimedOutException) {
            return SolutionVerificationResult::error('Превышено время ожидания прогона Vitest.');
        } catch (Throwable $exception) {
            return SolutionVerificationResult::error($exception->getMessage());
        } finally {
            if ($sandbox !== null) {
                TaskTestSandbox::delete($sandbox);
            }
        }
    }
}