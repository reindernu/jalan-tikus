<?php

declare(strict_types=1);

namespace App\Filament\Resources\PracticalResource\Pages;

use App\Filament\Resources\PracticalResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditPractical extends EditRecord
{
    use Translatable;

    protected static string $resource = PracticalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
