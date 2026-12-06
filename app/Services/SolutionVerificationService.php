<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class SolutionVerificationService
{
    public function __construct(
        private readonly LocalVitestSolutionRunner $localRunner,
        private readonly IsolatedDockerVitestRunner $isolatedRunner,
    ) {}

    public function verify(Task $task, string $solutionBody): SolutionVerificationResult
    {
        $driver = (string) config('task_tests.solution_runner', 'local');

        if ($driver === 'isolated' && ! $this->isolatedRunnerIsAvailable()) {
            if (app()->isProduction()) {
                return SolutionVerificationResult::error(
                    'Изолированный прогон недоступен: Docker не найден. Запустите очередь в сервисе queue (с docker.sock) или задайте TASK_SOLUTION_RUNNER=local только для отладки.',
                );
            }

            Log::warning('TASK_SOLUTION_RUNNER=isolated, но Docker недоступен — прогон решения через локальный Vitest.');

            return $this->localRunner->verify($task, $solutionBody);
        }

        if ($driver === 'isolated') {
            return $this->isolatedRunner->verify($task, $solutionBody);
        }

        return $this->localRunner->verify($task, $solutionBody);
    }

    private function isolatedRunnerIsAvailable(): bool
    {
        static $available = null;

        if ($available !== null) {
            return $available;
        }

        $docker = (string) config('task_tests.isolated_runner.docker_binary', 'docker');
        $process = new Process([$docker, 'version']);
        $process->run();

        $available = $process->isSuccessful();

        return $available;
    }
}