<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\Pages;

use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Filament\Resources\ExpeditionResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateExpedition extends CreateRecord
{
    use Translatable;

    protected static string $resource = ExpeditionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        if (isset($data['status']) && $data['status'] === ExpeditionStatus::Published->value) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
