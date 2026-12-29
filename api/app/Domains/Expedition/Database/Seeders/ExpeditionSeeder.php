<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Seeders;

use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use Illuminate\Database\Seeder;

class ExpeditionSeeder extends Seeder
{
    private const EXPEDITION_SLUG = 'mountain-to-sea';

    /** @var list<string> Waypoint slugs in recommended order */
    private array $waypointSlugs = [
        'sidemen-valley',
        'iseh-putung-ridge',
        'river-villages-and-rice',
        'kusamba-salt-makers',
        'pantai-klotok',
        'bias-tugel',
    ];

    public function run(): void
    {
        $expedition = $this->seedExpedition();
        $this->attachWaypoints($expedition);
    }

    private function seedExpedition(): Expedition
    {
        $existing = Expedition::withTrashed()
            ->where('slug', self::EXPEDITION_SLUG)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return Expedition::create([
            'title' => ['en' => 'Mountain to Sea'],
            'tagline' => ['en' => 'From the volcano fields to the black-sand coast'],
            'summary' => ['en' => 'PLACEHOLDER — A one-day motorbike expedition from the high rice terraces of eastern Bali to the black-sand fishing beach at Bias Tugel.'],
            'transport' => Transport::Motorbike,
            'days' => 1,
            'distance_km' => 47,
            'difficulty' => Difficulty::Moderate,
            'start_area' => ['en' => 'Klungkung area'],
            'status' => ExpeditionStatus::Draft,
        ]);
    }

    private function attachWaypoints(Expedition $expedition): void
    {
        foreach ($this->waypointSlugs as $index => $slug) {
            $waypoint = Waypoint::withTrashed()->where('slug', $slug)->firstOrFail();

            $alreadyAttached = $expedition->waypoints()
                ->withTrashed()
                ->where('waypoints.id', $waypoint->id)
                ->exists();

            if ($alreadyAttached) {
                continue;
            }

            $expedition->waypoints()->attach($waypoint->id, ['sort_order' => $index]);
        }
    }
}
