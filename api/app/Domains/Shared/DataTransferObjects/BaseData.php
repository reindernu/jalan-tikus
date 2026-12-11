<?php

declare(strict_types=1);

namespace App\Domains\Shared\DataTransferObjects;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Source: VillaOps Shared/Data/BaseData (folder name from Bali Compass), plus validateSubset() named in the VillaOps DTO contract.
 *
 * - rules(): the only place field rules live. No FormRequests.
 * - fromRequest(): validate, then build. Used by controllers.
 * - fromArray(): build from already-validated data. Used by jobs, commands, imports.
 *   The default spreads keys onto the constructor, so an unknown or missing key fails loudly.
 *   Override it when you need casts (enums, ints) or defaults, like Bali Compass ServiceData.
 * - validateSubset(): PATCH. Validates only the fields that were sent and returns them,
 *   so "not sent" and "sent as null" stay different. The Action updates exactly those keys.
 */
abstract class BaseData
{
    /** @return array<string, mixed> */
    abstract public static function rules(): array;

    public static function fromRequest(Request $request): static
    {
        return static::fromArray(
            Validator::make($request->all(), static::rules())->validate()
        );
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): static
    {
        /** @phpstan-ignore new.static */
        return new static(...$data);
    }

    /** @return array<string, mixed> */
    public static function validateSubset(Request $request): array
    {
        $sent = array_keys($request->all());
        $rules = array_filter(
            static::rules(),
            fn (string $field): bool => in_array(explode('.', $field)[0], $sent, true),
            ARRAY_FILTER_USE_KEY,
        );

        return Validator::make($request->all(), $rules)->validate();
    }
}
