<?php

return [

    /*
    | Каталог sandbox для Vitest. Не storage_path(): в Docker compose storage часто
    | на named volume, а docker run монтирует пути с хоста (TASK_TEST_HOST_PROJECT_ROOT).
    */
    'sandbox' => [
        'path' => env('TASK_TEST_SANDBOX_PATH', base_path('var/task-test-sandbox')),
    ],

    'xai' => [
        'api_key' => env('XAI_API_KEY'),
        'base_url' => env('XAI_BASE_URL', 'https://api.x.ai/v1'),
        'model' => env('XAI_MODEL', 'grok-3-mini'),
        'timeout' => (int) env('XAI_TIMEOUT', 90),
    ],

    'runner' => [
        'process_timeout' => (int) env('TASK_TEST_RUNNER_TIMEOUT', 60),
        'max_reference_length' => (int) env('TASK_TEST_MAX_REFERENCE_LENGTH', 50_000),
        'max_test_code_length' => (int) env('TASK_TEST_MAX_TEST_CODE_LENGTH', 100_000),
        'node_binary' => env('TASK_TEST_NODE_BINARY', 'node'),
        'npx_binary' => env('TASK_TEST_NPX_BINARY', 'npx'),
    ],

    'solution_runner' => env('TASK_SOLUTION_RUNNER', 'local'),

    'isolated_runner' => [
        'docker_binary' => env('TASK_TEST_DOCKER_BINARY', 'docker'),
        'image' => env('TASK_TEST_RUNNER_IMAGE', 'plexor-task-test-runner'),
        // Путь к корню репозитория на хосте: docker run из контейнера queue монтирует пути хоста, не /var/www.
        'host_project_root' => env('TASK_TEST_HOST_PROJECT_ROOT', base_path()),
        'memory' => env('TASK_TEST_RUNNER_MEMORY', '512m'),
        'cpus' => env('TASK_TEST_RUNNER_CPUS', '1'),
        'pids_limit' => (int) env('TASK_TEST_RUNNER_PIDS_LIMIT', 128),
        'process_timeout' => (int) env('TASK_TEST_ISOLATED_TIMEOUT', 90),
    ],

];