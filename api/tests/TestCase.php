<?php

declare(strict_types=1);

namespace Tests;

// use App\Domains\Identity\Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/** Source: VillaOps TestCase: roles exist before every test. RoleSeeder re-enabled in commit 5. */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // app(RoleSeeder::class)->run();
    }
}
