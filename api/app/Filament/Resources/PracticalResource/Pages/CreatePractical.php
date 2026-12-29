<?php

declare(strict_types=1);

namespace App\Filament\Resources\PracticalResource\Pages;

use App\Filament\Resources\PracticalResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreatePractical extends CreateRecord
{
    use Translatable;

    protected static string $resource = PracticalResource::class;
}
