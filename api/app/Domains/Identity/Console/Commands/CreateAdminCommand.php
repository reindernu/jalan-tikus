<?php

declare(strict_types=1);

namespace App\Domains\Identity\Console\Commands;

use App\Domains\Identity\Actions\CreateUserAction;
use App\Domains\Identity\DataTransferObjects\CreateUserData;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the first super-admin, or promotes an existing user. No password in .env or the repo.
 * (Planned in all three setup plans; VillaOps seeds from .env keys instead.)
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin {email} {--first-name=Admin}';

    protected $description = 'Create a super-admin, or promote an existing user';

    public function handle(CreateUserAction $createUser): int
    {
        $email = (string) $this->argument('email');
        $existing = User::where('email', $email)->first();

        if ($existing !== null) {
            $existing->assignRole(Role::SuperAdmin->value);
            $this->info("Promoted {$email} to super-admin.");

            return self::SUCCESS;
        }

        $input = [
            'first_name' => (string) $this->option('first-name'),
            'email' => $email,
            'password' => (string) $this->secret('Password (min 12 characters)'),
        ];

        $validator = Validator::make($input, CreateUserData::rules());
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $createUser->handle(CreateUserData::fromArray($validator->validated()), Role::SuperAdmin);
        $this->info("Created super-admin {$email}.");

        return self::SUCCESS;
    }
}
