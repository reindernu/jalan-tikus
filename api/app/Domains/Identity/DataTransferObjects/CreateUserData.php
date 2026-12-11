<?php

declare(strict_types=1);

namespace App\Domains\Identity\DataTransferObjects;

use App\Domains\Shared\DataTransferObjects\BaseData;

class CreateUserData extends BaseData
{
    public function __construct(
        public readonly string $first_name,
        public readonly string $email,
        public readonly string $password,
        public readonly ?string $last_name = null,
        public readonly string $locale = 'en',
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
            'locale' => ['nullable', 'string', 'in:en,id'],
        ];
    }
}
