<?php

declare(strict_types=1);

// Source: VillaOps MeTest, without account.

use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;

it('returns the authenticated user shape', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);
    $token = $user->createToken('test', ['*'], now()->addDays(90));

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonStructure(['data' => ['id', 'first_name', 'last_name', 'email', 'locale', 'roles']])
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.roles.0', Role::Admin->value);
});

it('returns 401 problem+json for guests', function () {
    $this->getJson('/api/v1/me')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json');
});
