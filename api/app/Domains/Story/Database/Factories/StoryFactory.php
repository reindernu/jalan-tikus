<?php

declare(strict_types=1);

namespace App\Domains\Story\Database\Factories;

use App\Domains\Story\Enums\StoryStatus;
use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Story>
 */
class StoryFactory extends Factory
{
    protected $model = Story::class;

    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(StoryType::cases())->value,
            'title' => ['en' => fake()->sentence()],
            'body' => null,
            'excerpt' => null,
            'contributor_name' => null,
            'contributor_description' => null,
            'spoken_language' => null,
            'consent_at' => null,
            'status' => StoryStatus::Draft->value,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => StoryStatus::Published->value]);
    }
}
