<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Enums;

enum Difficulty: string
{
    case Easy = 'easy';
    case Moderate = 'moderate';
    case Hard = 'hard';
}
