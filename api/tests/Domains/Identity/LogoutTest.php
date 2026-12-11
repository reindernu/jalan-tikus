<?php

declare(strict_types=1);

use App\Domains\Identity\Models\User;

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('returns 401 problem+json when not authenticated', function () {
    $this->postJson('/api/v1/auth/logout')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json');
});
