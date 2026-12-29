<?php

declare(strict_types=1);

namespace App\Filament\Resources\PracticalResource\Pages;

use App\Filament\Resources\PracticalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListPracticals extends ListRecords
{
    use Translatable;

    protected static string $resource = PracticalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
