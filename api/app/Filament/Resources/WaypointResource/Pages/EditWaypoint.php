<?php

declare(strict_types=1);

namespace App\Filament\Resources\WaypointResource\Pages;

use App\Domains\Expedition\Models\Waypoint;
use App\Filament\Resources\WaypointResource;
use Clickbar\Magellan\Data\Geometries\Point;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditWaypoint extends EditRecord
{
    use Translatable;

    protected static string $resource = WaypointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Waypoint $record */
        $record = $this->getRecord();
        if ($record->location instanceof Point) {
            $data['coordinates'] = round($record->location->getLatitude(), 7).', '.round($record->location->getLongitude(), 7);
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (empty($data['slug'])) {
            /** @var Waypoint $record */
            $record = $this->getRecord();
            $data['slug'] = $record->slug;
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
