<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Factories;

use App\Domains\Expedition\Models\Waypoint;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Waypoint>
 */
class WaypointFactory extends Factory
{
    protected $model = Waypoint::class;

    public function definition(): array
    {
        return [
            'name' => ['en' => fake()->city()],
            'location' => Point::makeGeodetic(
                fake()->latitude(-8.9, -8.4),
                fake()->longitude(115.1, 115.7),
            ),
            'warning' => null,
            'google_maps_url' => null,
        ];
    }
}
