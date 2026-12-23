<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoryResource\Pages;

use App\Filament\Resources\StoryResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateStory extends CreateRecord
{
    use Translatable;

    protected static string $resource = StoryResource::class;
}
