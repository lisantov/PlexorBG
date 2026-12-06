<?php

return [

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

];