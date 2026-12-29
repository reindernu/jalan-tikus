<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Seeders;

use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Practical;
use Illuminate\Database\Seeder;

class PracticalSeeder extends Seeder
{
    public function run(): void
    {
        $practicals = [
            [
                'title' => 'Getting Around',
                'body' => 'PLACEHOLDER — The road between Sidemen and Iseh is paved but narrow. Allow extra time in the wet season and watch for trucks on the descent to Kusamba.',
                'add_to_every_expedition' => true,
            ],
            [
                'title' => 'Fuel and Water',
                'body' => 'PLACEHOLDER — Fill your tank before leaving Klungkung. Warungs along the route sell bottled water; carry at least one litre.',
                'add_to_every_expedition' => false,
            ],
        ];

        foreach ($practicals as $data) {
            $exists = Practical::withTrashed()
                ->whereRaw("title->>'en' = ?", [$data['title']])
                ->exists();

            if ($exists) {
                continue;
            }

            Practical::create([
                'title' => ['en' => $data['title']],
                'body' => ['en' => $data['body']],
                'add_to_every_expedition' => $data['add_to_every_expedition'],
                'status' => StoryStatus::Draft,
            ]);
        }
    }
}
