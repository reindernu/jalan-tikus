<?php

declare(strict_types=1);

namespace App\Domains\Story\Enums;

enum StoryStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
