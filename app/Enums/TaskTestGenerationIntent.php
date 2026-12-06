<?php

namespace App\Enums;

enum TaskTestGenerationIntent: string
{
    case Approve = 'approve';
    case AdminPublish = 'admin_publish';
    case Regenerate = 'regenerate';
}