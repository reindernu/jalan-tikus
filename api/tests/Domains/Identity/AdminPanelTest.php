<?php

declare(strict_types=1);

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;

it('shows the admin login page', function () {
    $this->get('/admin/login')->assertOk();
});

it('allows an admin to access the admin panel', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    $this->actingAs($user)->get('/admin')->assertSuccessful();
});

it('denies access to a user without a role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});
