<?php

declare(strict_types=1);

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\DataTransferObjects\CreateUserData;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Shared\Actions\BaseAction;

/** Used by app:create-admin. Authorization is skipped only because the caller is a server command, not a user. */
class CreateUserAction extends BaseAction
{
    public function handle(CreateUserData $data, ?Role $role = null): User
    {
        return $this->transact(function () use ($data, $role) {
            $user = User::create([
                'first_name' => $data->first_name,
                'last_name' => $data->last_name,
                'email' => $data->email,
                'password' => $data->password,
                'locale' => $data->locale,
            ]);

            if ($role !== null) {
                $user->assignRole($role->value);
            }

            return $user;
        });
    }
}
