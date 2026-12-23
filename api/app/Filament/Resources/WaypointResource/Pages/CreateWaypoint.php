<?php

declare(strict_types=1);

namespace App\Filament\Resources\WaypointResource\Pages;

use App\Filament\Resources\WaypointResource;
use Clickbar\Magellan\Data\Geometries\Point;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateWaypoint extends CreateRecord
{
    use Translatable;

    protected static string $resource = WaypointResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        return $this->parseCoordinates($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function parseCoordinates(array $data): array
    {
        if (isset($data['coordinates']) && is_string($data['coordinates']) && str_contains($data['coordinates'], ',')) {
            [$lat, $lng] = array_map('trim', explode(',', $data['coordinates'], 2));
            $data['location'] = Point::makeGeodetic((float) $lat, (float) $lng);
        }
        unset($data['coordinates']);

        return $data;
    }
}
