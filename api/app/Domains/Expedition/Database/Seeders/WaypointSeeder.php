<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Database\Seeders;

use App\Domains\Expedition\Models\Waypoint;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Seeder;

class WaypointSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->waypoints() as $data) {
            $exists = Waypoint::withTrashed()
                ->where('slug', $data['slug'])
                ->exists();

            if ($exists) {
                continue;
            }

            // Slug auto-generated from name->en via HasSlug
            Waypoint::create([
                'name' => ['en' => $data['name']],
                // Coordinates are unverified placeholders — replace before publishing
                'location' => Point::makeGeodetic($data['lat'], $data['lng']),
            ]);
        }
    }

    /** @return list<array{slug: string, name: string, lat: float, lng: float}> */
    public function waypoints(): array
    {
        return [
            // Unverified placeholder coordinates
            ['slug' => 'sidemen-valley', 'name' => 'Sidemen Valley', 'lat' => -8.520, 'lng' => 115.520],
            ['slug' => 'iseh-putung-ridge', 'name' => 'Iseh / Putung Ridge', 'lat' => -8.470, 'lng' => 115.510],
            ['slug' => 'river-villages-and-rice', 'name' => 'River Villages and Rice', 'lat' => -8.510, 'lng' => 115.490],
            ['slug' => 'kusamba-salt-makers', 'name' => 'Kusamba Salt Makers', 'lat' => -8.555, 'lng' => 115.498],
            ['slug' => 'pantai-klotok', 'name' => 'Pantai Klotok', 'lat' => -8.600, 'lng' => 115.513],
            ['slug' => 'bias-tugel', 'name' => 'Bias Tugel', 'lat' => -8.618, 'lng' => 115.515],
        ];
    }
}
