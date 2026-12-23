<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Factories;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Story\Models\Story;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StorybookNode>
 */
class StorybookNodeFactory extends Factory
{
    protected $model = StorybookNode::class;

    public function definition(): array
    {
        return [
            'expedition_id' => Expedition::factory(),
            'story_id' => Story::factory(),
            'parent_id' => null,
            'waypoint_id' => null,
            'sort_order' => fake()->numberBetween(0, 99),
        ];
    }
}
