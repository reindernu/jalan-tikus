<?php

declare(strict_types=1);

namespace App\Domains\Identity\Enums;

enum Role: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
}
