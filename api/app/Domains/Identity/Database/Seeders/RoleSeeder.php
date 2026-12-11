<?php

declare(strict_types=1);

namespace App\Domains\Identity\Database\Seeders;

use App\Domains\Identity\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

/** Source: VillaOps RoleSeeder. Idempotent: deploy/release.sh runs it on every release. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            SpatieRole::firstOrCreate(['name' => $role->value, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
