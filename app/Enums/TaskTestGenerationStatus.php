<?php

namespace App\Enums;

enum TaskTestGenerationStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}