<?php

declare(strict_types=1);

namespace App\Domains\Info\Events;

use App\Domains\Info\Models\Practical;

class PracticalSwitchedOn
{
    public function __construct(public readonly Practical $practical) {}
}
