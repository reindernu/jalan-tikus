<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests live in tests/Domains/<Domain>/ (Bali Compass layout), against a real database (VillaOps).
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Domains');
