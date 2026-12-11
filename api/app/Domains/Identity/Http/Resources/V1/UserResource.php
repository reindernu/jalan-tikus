<?php

declare(strict_types=1);

namespace App\Domains\Identity\Http\Resources\V1;

use App\Domains\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Source: VillaOps UserResource, without account.
 * Its TypeScript type (pwa/src/domains/identity/types/user.ts) changes in the same commit.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'locale' => $this->locale,
            'roles' => $this->getRoleNames()->values(),
        ];
    }
}
