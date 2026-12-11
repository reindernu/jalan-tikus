<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\LogoutAction;
use App\Domains\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/**
 * Source: VillaOps AuthController — login removed per Jalan Tikus decision.
 * Riders authenticate via magic link or social auth (not password).
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly LogoutAction $logoutAction,
    ) {}

    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $this->logoutAction->handle($user);

        return response()->noContent();
    }
}
