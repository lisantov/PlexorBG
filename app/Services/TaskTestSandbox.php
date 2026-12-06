<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TaskTestSandbox
{
    /**
     * Создаёт временный каталог Vitest и возвращает абсолютный путь.
     */
    public static function create(string $solutionModule, string $testCode): string
    {
        $solutionModule = trim($solutionModule);
        $testCode = trim($testCode);

        if ($solutionModule === '' || $testCode === '') {
            throw new \InvalidArgumentException('Solution module and test code are required.');
        }

        $root = (string) config('task_tests.sandbox.path');
        File::ensureDirectoryExists($root);

        $sandbox = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.Str::uuid()->toString();
        File::ensureDirectoryExists($sandbox);

        File::put($sandbox.'/solution.mjs', $solutionModule);
        File::put($sandbox.'/solution.test.ts', $testCode);
        File::put($sandbox.'/vitest.config.ts', self::isolatedVitestConfig());
        File::put($sandbox.'/package.json', json_encode([
            'private' => true,
            'type' => 'module',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        return $sandbox;
    }

    public static function delete(string $sandbox): void
    {
        if (File::isDirectory($sandbox)) {
            File::deleteDirectory($sandbox);
        }
    }

    /**
     * Абсолютный путь sandbox для `-v` при `docker run` с хоста (Docker socket в queue-контейнере).
     */
    public static function dockerBindMountPath(string $absoluteSandboxPath): string
    {
        $hostRoot = rtrim(str_replace('\\', '/', (string) config('task_tests.isolated_runner.host_project_root')), '/');
        $projectRoot = str_replace('\\', '/', base_path());
        $absoluteSandboxPath = str_replace('\\', '/', $absoluteSandboxPath);

        if ($hostRoot === '' || ! str_starts_with($absoluteSandboxPath, $projectRoot)) {
            return $absoluteSandboxPath;
        }

        $relative = ltrim(substr($absoluteSandboxPath, strlen($projectRoot)), '/');

        return $hostRoot.'/'.$relative;
    }

    /**
     * Конфиг для локального прогона (vitest из корня репозитория).
     */
    public static function localVitestConfig(): string
    {
        $base = str_replace('\\', '/', base_path());

        return <<<TS
import { defineConfig } from 'vitest/config';

export default defineConfig({
    resolve: {
        alias: {
            vitest: '{$base}/node_modules/vitest',
        },
    },
    test: {
        include: ['**/*.test.ts'],
        environment: 'node',
    },
});
TS;
    }

    /**
     * Конфиг для изолированного runner-образа (vitest уже в PATH образа).
     */
    public static function isolatedVitestConfig(): string
    {
        return <<<'TS'
import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        include: ['**/*.test.ts'],
        environment: 'node',
    },
});
TS;
    }
}