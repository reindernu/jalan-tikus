<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Factories;

use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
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
            'expedition_id' => null,
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => fake()->numberBetween(0, 99),
            'title' => ['en' => fake()->sentence()],
            'body' => null,
            'status' => StoryStatus::Draft->value,
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => StoryStatus::Published->value]);
    }
}
