<?php

namespace App\Services\Contracts;

use App\Models\Task;
use App\Services\SolutionVerificationResult;

interface SolutionVerificationRunner
{
    public function verify(Task $task, string $solutionBody): SolutionVerificationResult;
}