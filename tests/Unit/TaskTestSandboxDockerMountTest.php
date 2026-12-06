<?php

namespace Tests\Unit;

use App\Services\TaskTestSandbox;
use Tests\TestCase;

class TaskTestSandboxDockerMountTest extends TestCase
{
    public function test_maps_project_path_to_host_root_for_docker_bind(): void
    {
        $hostRoot = '/home/dev/PlexorBG';
        $projectRoot = base_path();

        config(['task_tests.isolated_runner.host_project_root' => $hostRoot]);

        $sandboxRoot = config('task_tests.sandbox.path');
        $sandbox = $sandboxRoot.'/example-id';
        $mapped = TaskTestSandbox::dockerBindMountPath($sandbox);

        $relative = ltrim(str_replace('\\', '/', substr($sandbox, strlen($projectRoot))), '/');

        $this->assertSame(
            $hostRoot.'/'.$relative,
            $mapped,
        );
    }
}