<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Factories;

use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Expedition\Models\Expedition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expedition>
 */
class ExpeditionFactory extends Factory
{
    protected $model = Expedition::class;

    public function definition(): array
    {
        return [
            'title' => ['en' => fake()->sentence(3)],
            'tagline' => ['en' => fake()->sentence()],
            'summary' => ['en' => fake()->paragraph()],
            'transport' => Transport::Motorbike->value,
            'days' => fake()->numberBetween(1, 5),
            'distance_km' => fake()->numberBetween(50, 200),
            'difficulty' => Difficulty::Moderate->value,
            'best_season' => null,
            'start_area' => ['en' => fake()->city()],
            'bounds' => null,
            'tiles_path' => null,
            'min_zoom' => null,
            'max_zoom' => null,
            'status' => ExpeditionStatus::Draft->value,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'status' => ExpeditionStatus::Published->value,
            'published_at' => now(),
        ]);
    }
}
