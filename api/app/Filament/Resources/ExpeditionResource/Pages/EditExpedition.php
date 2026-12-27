<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\Pages;

use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Models\Expedition;
use App\Filament\Resources\ExpeditionResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditExpedition extends EditRecord
{
    use Translatable;

    protected static string $resource = ExpeditionResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getRelationManagersContentComponent(): Component
    {
        $component = parent::getRelationManagersContentComponent();

        if ($component instanceof Tabs) {
            $component->contained(true);
        }

        return $component;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('book')
                ->label('Book')
                ->url(fn (): string => ExpeditionResource::getUrl('book', ['record' => $this->getRecord()]))
                ->icon('heroicon-o-book-open')
                ->color('gray'),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Expedition $record */
        $record = $this->getRecord();

        if (empty($data['slug'])) {
            $data['slug'] = $record->slug;
        }

        if (
            isset($data['status']) &&
            $data['status'] === ExpeditionStatus::Published->value &&
            $record->published_at === null
        ) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
