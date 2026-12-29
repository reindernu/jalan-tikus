<?php

declare(strict_types=1);

namespace App\Filament\Resources\VoiceResource\Pages;

use App\Filament\Resources\VoiceResource;
use Clickbar\Magellan\Data\Geometries\Point;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateVoice extends CreateRecord
{
    use Translatable;

    protected static string $resource = VoiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $locationType = $data['location_type'] ?? null;
        unset($data['location_type']);

        if ($locationType === 'waypoint') {
            $data['location'] = null;
            $data['radius_m'] = null;
            unset($data['coordinates']);

            return $data;
        }

        $data['waypoint_id'] = null;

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
