<?php

declare(strict_types=1);

namespace App\Filament\Resources\VoiceResource\Pages;

use App\Domains\Info\Models\Voice;
use App\Filament\Resources\VoiceResource;
use Clickbar\Magellan\Data\Geometries\Point;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditVoice extends EditRecord
{
    use Translatable;

    protected static string $resource = VoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Voice $record */
        $record = $this->getRecord();

        $data['location_type'] = ! empty($data['waypoint_id']) ? 'waypoint' : 'area';

        if ($record->location instanceof Point) {
            $data['coordinates'] = $record->location->getLatitude().', '.$record->location->getLongitude();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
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
        } elseif (array_key_exists('coordinates', $data) && empty($data['coordinates'])) {
            $data['location'] = null;
        }
        unset($data['coordinates']);

        return $data;
    }
}
