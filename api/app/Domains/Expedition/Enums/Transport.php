<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Enums;

enum Transport: string
{
    case Motorbike = 'motorbike';
    case Bicycle = 'bicycle';
    case Ebike = 'ebike';
    case Mixed = 'mixed';
}
