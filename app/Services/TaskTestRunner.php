<?php

namespace App\Services;

use App\Models\Task;
use App\Support\TaskSolutionCode;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class TaskTestRunner
{
    /**
     * Прогоняет эталон тренажёра (тело + параметры из БД) против Vitest-сьюта.
     */
    public function runForTask(Task $task, string $testCode): TaskTestRunResult
    {
        $task->refresh();

        $body = $task->referenceBody();

        if ($body === '') {
            return TaskTestRunResult::failure('Эталонный код не задан.');
        }

        $module = TaskSolutionCode::assemble($task->functionParameters(), $body);

        return $this->runAssembledModule($module, $testCode);
    }

    /**
     * Прогоняет Vitest против уже собранного solution.mjs и сгенерированного сьюта.
     */
    public function runReferenceAgainstTests(string $referenceCode, string $testCode): TaskTestRunResult
    {
        return $this->runAssembledModule($referenceCode, $testCode);
    }

    private function runAssembledModule(string $referenceCode, string $testCode): TaskTestRunResult
    {
        $referenceCode = trim($referenceCode);
        $testCode = trim($testCode);

        $maxReference = (int) config('task_tests.runner.max_reference_length');
        $maxTests = (int) config('task_tests.runner.max_test_code_length');

        if ($referenceCode === '') {
            return TaskTestRunResult::failure('Эталонный код не задан.');
        }

        if (strlen($referenceCode) > $maxReference) {
            return TaskTestRunResult::failure('Эталонный код слишком длинный.');
        }

        if ($testCode === '') {
            return TaskTestRunResult::failure('Код автотестов пуст.');
        }

        if (strlen($testCode) > $maxTests) {
            return TaskTestRunResult::failure('Код автотестов слишком длинный.');
        }

        $sandbox = null;

        try {
            $sandbox = TaskTestSandbox::create($referenceCode, $testCode);
            File::put(
                $sandbox.'/vitest.config.ts',
                TaskTestSandbox::localVitestConfig(),
            );

            $timeout = (int) config('task_tests.runner.process_timeout');
            $npx = (string) config('task_tests.runner.npx_binary');

            $process = new Process(
                [$npx, 'vitest', 'run', '--config', $sandbox.'/vitest.config.ts', '--root', $sandbox],
                base_path(),
                null,
                null,
                $timeout,
            );

            $process->run();

            if (! $process->isSuccessful()) {
                $output = trim($process->getErrorOutput()."\n".$process->getOutput());

                return TaskTestRunResult::failure($output !== '' ? $output : 'Vitest завершился с ошибкой.');
            }

            return TaskTestRunResult::success();
        } catch (ProcessTimedOutException) {
            return TaskTestRunResult::failure('Превышено время ожидания прогона Vitest.');
        } catch (Throwable $exception) {
            return TaskTestRunResult::failure($exception->getMessage());
        } finally {
            if ($sandbox !== null) {
                TaskTestSandbox::delete($sandbox);
            }
        }
    }
}