<?php

declare(strict_types=1);

namespace App\Domains\Identity\Enums;

/**
 * Source: VillaOps Role enum; values from Bali Compass ('super-admin', 'admin').
 * Account roles only (what the account may do). A profile type (customer, provider) is not a role.
 * Add a role: add a case, deploy. RoleSeeder runs on every release and creates it.
 */
enum Role: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
}
