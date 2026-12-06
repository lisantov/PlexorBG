<?php

namespace App\Enums;

enum SolutionVerificationStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Running = 'running';
    case Passed = 'passed';
    case Failed = 'failed';
    case Error = 'error';
}