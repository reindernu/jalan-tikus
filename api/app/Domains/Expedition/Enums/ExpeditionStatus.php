<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Enums;

enum ExpeditionStatus: string
{
    case Draft = 'draft';
    case Pilot = 'pilot';
    case Published = 'published';
    case Archived = 'archived';
}
