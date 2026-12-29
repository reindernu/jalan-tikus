<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Seeders;

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Voice;
use Illuminate\Database\Seeder;

class VoiceSeeder extends Seeder
{
    public function run(): void
    {
        $title = 'A Farmer on the Ridge';

        $exists = Voice::withTrashed()
            ->whereRaw("title->>'en' = ?", [$title])
            ->exists();

        if ($exists) {
            return;
        }

        $waypoint = Waypoint::withTrashed()
            ->where('slug', 'iseh-putung-ridge')
            ->first();

        Voice::create([
            'waypoint_id' => $waypoint?->id,
            'title' => ['en' => $title],
            'body' => ['en' => 'PLACEHOLDER — A rice farmer describes the land between Sidemen and Iseh, and what has changed since the road was paved.'],
            'contributor_name' => 'Ketut (placeholder)',
            'spoken_language' => 'id',
            'consent_at' => null,
            'status' => StoryStatus::Draft,
        ]);
    }
}
