<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Seeders;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
use Illuminate\Database\Seeder;

class StorySeeder extends Seeder
{
    private const EXPEDITION_SLUG = 'mountain-to-sea';

    public function run(): void
    {
        $expedition = Expedition::withTrashed()
            ->where('slug', self::EXPEDITION_SLUG)
            ->firstOrFail();

        $sidemanWaypoint = Waypoint::withTrashed()->where('slug', 'sidemen-valley')->firstOrFail();

        // Top-level chapters (no parent, no waypoint)
        $before = $this->seedStory($expedition, [
            'title' => 'Before you ride',
            'body' => 'PLACEHOLDER — What to know before you set off: fuel, water, and the rhythm of the road.',
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => 0,
        ]);

        $mountain = $this->seedStory($expedition, [
            'title' => 'Towards the mountain',
            'body' => 'PLACEHOLDER — The road climbs through rice terraces toward the flanks of Agung. Villages thin out and the air cools.',
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => 1,
        ]);

        $this->seedStory($expedition, [
            'title' => 'Following the water',
            'body' => 'PLACEHOLDER — Every river here flows from the mountain to the sea. Follow one down.',
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => 2,
        ]);

        $this->seedStory($expedition, [
            'title' => 'Where the island ends',
            'body' => 'PLACEHOLDER — The coast at Kusamba is black sand and fishing prahu. The sea is a working sea.',
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => 3,
        ]);

        $this->seedStory($expedition, [
            'title' => 'After the ride',
            'body' => 'PLACEHOLDER — What stays with you: a smell, a sound, a face.',
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => 4,
        ]);

        // Stories nested under "Towards the mountain"
        if ($mountain !== null) {
            $this->seedStory($expedition, [
                'title' => 'The farmers who stayed',
                'body' => 'PLACEHOLDER — A handful of families still farm the steep terraces between Sidemen and Iseh, keeping methods that most of Bali has abandoned.',
                'parent_id' => (string) $mountain->id,
                'waypoint_id' => null,
                'sort_order' => 0,
            ]);
        }

        // Stories nested under "Before you ride"
        if ($before !== null) {
            $this->seedStory($expedition, [
                'title' => 'The road in brief',
                'body' => 'PLACEHOLDER — Klungkung to Sidemen on the east road, then north to the ridge, then down to the coast. One day, 47 kilometres.',
                'parent_id' => (string) $before->id,
                'waypoint_id' => null,
                'sort_order' => 0,
            ]);
        }

        // One waypoint story at Sidemen Valley (not in book tree)
        $this->seedStory($expedition, [
            'title' => 'Sidemen Valley',
            'body' => 'PLACEHOLDER — The valley sits at the foot of Mount Agung. Rice terraces descend from the ridge to the river below.',
            'parent_id' => null,
            'waypoint_id' => (string) $sidemanWaypoint->id,
            'sort_order' => 0,
        ]);
    }

    /**
     * @param  array{title: string, body: string, parent_id: string|null, waypoint_id: string|null, sort_order: int}  $data
     */
    private function seedStory(Expedition $expedition, array $data): ?Story
    {
        $exists = Story::withTrashed()
            ->where('expedition_id', $expedition->id)
            ->whereRaw("title->>'en' = ?", [$data['title']])
            ->exists();

        if ($exists) {
            return Story::withTrashed()
                ->where('expedition_id', $expedition->id)
                ->whereRaw("title->>'en' = ?", [$data['title']])
                ->first();
        }

        return Story::create([
            'expedition_id' => $expedition->id,
            'parent_id' => $data['parent_id'],
            'waypoint_id' => $data['waypoint_id'],
            'sort_order' => $data['sort_order'],
            'title' => ['en' => $data['title']],
            'body' => ['en' => $data['body']],
            'status' => StoryStatus::Draft,
        ]);
    }
}
