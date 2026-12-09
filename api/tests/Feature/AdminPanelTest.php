<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('shows the admin login page', function () {
    $this->get('/admin/login')->assertOk();
});

it('allows a superadmin to access the admin panel', function () {
    Role::create(['name' => 'superadmin', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->assignRole('superadmin');

    $this->actingAs($user)->get('/admin')->assertSuccessful();
});

it('denies access to a user without a role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});
