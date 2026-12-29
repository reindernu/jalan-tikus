<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Actions;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Info\Models\Practical;

class AttachPracticalToAllExpeditionsAction
{
    public function handle(Practical $practical): void
    {
        Expedition::query()
            ->whereDoesntHave('practicals', fn ($q) => $q->where('practicals.id', $practical->id))
            ->each(function (Expedition $expedition) use ($practical): void {
                $max = $expedition->practicals()->max('expedition_practical.sort_order');
                $expedition->practicals()->attach($practical->id, [
                    'sort_order' => ($max === null ? -1 : (int) $max) + 1,
                ]);
            });
    }
}
