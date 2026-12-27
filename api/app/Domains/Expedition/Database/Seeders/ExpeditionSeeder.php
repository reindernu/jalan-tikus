<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Seeders;

use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Story\Models\Story;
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
        $this->seedStorybookNodes($expedition);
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

    private function seedStorybookNodes(Expedition $expedition): void
    {
        $intro = Story::withTrashed()
            ->whereRaw("title->>'en' = ?", ['Mountain to Sea — Introduction'])
            ->firstOrFail();

        $chapter = Story::withTrashed()
            ->whereRaw("title->>'en' = ?", ['Along the Eastern Spine'])
            ->firstOrFail();

        $practical = Story::withTrashed()
            ->whereRaw("title->>'en' = ?", ['Getting Around'])
            ->firstOrFail();

        $saltMakers = Story::withTrashed()
            ->whereRaw("title->>'en' = ?", ['The Salt Makers of Kusamba'])
            ->firstOrFail();

        $localVoice = Story::withTrashed()
            ->whereRaw("title->>'en' = ?", ['A Farmer on the Ridge'])
            ->firstOrFail();

        $sidemanWaypoint = Waypoint::withTrashed()
            ->where('slug', 'sidemen-valley')
            ->firstOrFail();

        $kusambaWaypoint = Waypoint::withTrashed()
            ->where('slug', 'kusamba-salt-makers')
            ->firstOrFail();

        // Intro at expedition level
        $this->seedNode($expedition, $intro, null, null, 0);

        // Chapter opens at Sidemen Valley
        $chapterNode = $this->seedNode($expedition, $chapter, null, (string) $sidemanWaypoint->id, 0);

        // Practical nested under chapter
        $chapterNode ??= StorybookNode::where('expedition_id', $expedition->id)
            ->where('story_id', $chapter->id)
            ->first();

        if ($chapterNode !== null) {
            $practicalNode = $this->seedNode($expedition, $practical, (string) $chapterNode->id, null, 0);

            // Local voice nested under practical (third level)
            $practicalNode ??= StorybookNode::where('expedition_id', $expedition->id)
                ->where('story_id', $practical->id)
                ->first();

            if ($practicalNode !== null) {
                $this->seedNode($expedition, $localVoice, (string) $practicalNode->id, null, 0);
            }
        }

        // Salt makers story at Kusamba waypoint
        $this->seedNode($expedition, $saltMakers, null, (string) $kusambaWaypoint->id, 0);
    }

    private function seedNode(
        Expedition $expedition,
        Story $story,
        ?string $parentId,
        ?string $waypointId,
        int $sortOrder,
    ): ?StorybookNode {
        $exists = StorybookNode::where('expedition_id', $expedition->id)
            ->where('story_id', $story->id)
            ->exists();

        if ($exists) {
            return null;
        }

        return StorybookNode::create([
            'expedition_id' => $expedition->id,
            'story_id' => $story->id,
            'parent_id' => $parentId,
            'waypoint_id' => $waypointId,
            'sort_order' => $sortOrder,
        ]);
    }
}
