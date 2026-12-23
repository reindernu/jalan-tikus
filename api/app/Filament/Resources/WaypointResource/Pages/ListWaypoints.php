<?php

declare(strict_types=1);

namespace App\Filament\Resources\WaypointResource\Pages;

use App\Filament\Resources\WaypointResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListWaypoints extends ListRecords
{
    use Translatable;

    protected static string $resource = WaypointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
