<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Expedition\Database\Seeders\ExpeditionSeeder;
use App\Domains\Expedition\Database\Seeders\WaypointSeeder;
use App\Domains\Identity\Database\Seeders\RoleSeeder;
use App\Domains\Story\Database\Seeders\StorySeeder;
use Illuminate\Database\Seeder;

class DevSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DevSeeder must not run in production.');
        }

        $this->call([
            RoleSeeder::class,
            StorySeeder::class,
            WaypointSeeder::class,
            ExpeditionSeeder::class,
        ]);
    }
}
