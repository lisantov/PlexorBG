<?php

namespace App\Enums;

enum NewsStatus: string
{
    case PUBLISHED = 'PUBLISHED';
    case DRAFT = 'DRAFT';
    case HIDDEN = 'HIDDEN';
    case ARCHIVED = 'ARCHIVED';
}