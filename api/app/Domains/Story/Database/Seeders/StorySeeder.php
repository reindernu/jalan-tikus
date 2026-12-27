<?php

declare(strict_types=1);

namespace App\Domains\Story\Database\Seeders;

use App\Domains\Story\Enums\StoryStatus;
use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use Illuminate\Database\Seeder;

class StorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->stories() as $data) {
            $exists = Story::withTrashed()
                ->whereRaw("title->>'en' = ?", [$data['title']])
                ->exists();

            if ($exists) {
                continue;
            }

            Story::create([
                'type' => $data['type'],
                'title' => ['en' => $data['title']],
                'body' => ['en' => $data['body']],
                'excerpt' => isset($data['excerpt']) ? ['en' => $data['excerpt']] : null,
                'status' => StoryStatus::Draft,
            ]);
        }
    }

    /** @return list<array{type: StoryType, title: string, body: string, excerpt?: string}> */
    public function stories(): array
    {
        return [
            [
                'type' => StoryType::Intro,
                'title' => 'Mountain to Sea — Introduction',
                'body' => 'PLACEHOLDER — The island drops from volcano to black-sand coast in a single day. This expedition follows that fall.',
                'excerpt' => 'PLACEHOLDER — From the high fields of Sidemen to the shore at Bias Tugel.',
            ],
            [
                'type' => StoryType::Chapter,
                'title' => 'Along the Eastern Spine',
                'body' => 'PLACEHOLDER — The villages on the eastern ridge have changed little since the Dutch drew their maps. The road is narrow and the views are long.',
            ],
            [
                'type' => StoryType::Story,
                'title' => 'The Salt Makers of Kusamba',
                'body' => 'PLACEHOLDER — Every sunrise, men drag hollow palm trunks to the black sand and coax salt from the sea. The work is exactly as old as the village.',
                'excerpt' => 'PLACEHOLDER — Salt has been made here the same way for three hundred years.',
            ],
            [
                'type' => StoryType::Practical,
                'title' => 'Getting Around',
                'body' => 'PLACEHOLDER — The road between Sidemen and Iseh is paved but narrow. Allow extra time in the wet season and watch for trucks on the descent to Kusamba.',
            ],
            [
                'type' => StoryType::LocalVoice,
                'title' => 'A Farmer on the Ridge',
                'body' => 'PLACEHOLDER — A rice farmer describes the land between Sidemen and Iseh, and what has changed since the road was paved.',
                'excerpt' => 'PLACEHOLDER — The fields look the same, but fewer people work them.',
            ],
        ];
    }
}
