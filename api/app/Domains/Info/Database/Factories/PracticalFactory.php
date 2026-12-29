<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Factories;

use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Practical;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Practical>
 */
class PracticalFactory extends Factory
{
    protected $model = Practical::class;

    public function definition(): array
    {
        return [
            'title' => ['en' => fake()->sentence()],
            'body' => null,
            'add_to_every_expedition' => false,
            'status' => StoryStatus::Draft->value,
        ];
    }

    public function switchedOn(): static
    {
        return $this->state(['add_to_every_expedition' => true]);
    }
}
