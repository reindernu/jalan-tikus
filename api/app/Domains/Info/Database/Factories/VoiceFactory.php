<?php

declare(strict_types=1);

namespace App\Domains\Info\Database\Factories;

use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Voice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voice>
 */
class VoiceFactory extends Factory
{
    protected $model = Voice::class;

    public function definition(): array
    {
        return [
            'waypoint_id' => null,
            'location' => null,
            'radius_m' => null,
            'title' => ['en' => fake()->sentence()],
            'body' => null,
            'contributor_name' => null,
            'contributor_description' => null,
            'spoken_language' => null,
            'consent_at' => null,
            'status' => StoryStatus::Draft->value,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => StoryStatus::Published->value,
            'consent_at' => now(),
        ]);
    }
}
