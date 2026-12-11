<?php

declare(strict_types=1);

namespace App\Domains\Shared\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Source: VillaOps (decision D28). The transaction, actor and audit hook run inside handle(), never around it.
 */
abstract class BaseAction
{
    protected function transact(\Closure $fn): mixed
    {
        return DB::transaction(function () use ($fn) {
            $result = $fn();
            $this->audit();

            return $result;
        });
    }

    protected function audit(): void {}
}
