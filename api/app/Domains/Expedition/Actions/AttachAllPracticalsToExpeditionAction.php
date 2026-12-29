<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Actions;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Info\Models\Practical;

class AttachAllPracticalsToExpeditionAction
{
    public function handle(Expedition $expedition): void
    {
        Practical::where('add_to_every_expedition', true)
            ->whereNotIn('id', fn ($q) => $q
                ->select('practical_id')
                ->from('expedition_practical')
                ->where('expedition_id', $expedition->id)
            )
            ->each(function (Practical $practical) use ($expedition): void {
                $max = $expedition->practicals()->max('expedition_practical.sort_order');
                $expedition->practicals()->attach($practical->id, [
                    'sort_order' => ($max === null ? -1 : (int) $max) + 1,
                ]);
            });
    }
}
