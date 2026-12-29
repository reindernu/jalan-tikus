<?php

declare(strict_types=1);

namespace App\Domains\Info\Enums;

enum StoryStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
