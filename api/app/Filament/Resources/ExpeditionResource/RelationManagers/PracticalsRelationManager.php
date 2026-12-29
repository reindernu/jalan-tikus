<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\RelationManagers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Info\Models\Practical;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PracticalsRelationManager extends RelationManager
{
    protected static string $relationship = 'practicals';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Practical $record): string => $record->getTranslation('title', 'en'))
            ->reorderable('expedition_practical.sort_order')
            ->afterReordering(fn () => Notification::make()->success()->title(__('Order saved'))->send())
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                IconColumn::make('add_to_every_expedition')
                    ->label('Every expedition')
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(
                        fn ($query, ?string $search) => filled($search)
                            ? $query->whereRaw("title->>'en' ilike ?", ['%'.$search.'%'])
                            : $query->whereNotIn('id', function ($q) {
                                /** @var Expedition $expedition */
                                $expedition = $this->getOwnerRecord();
                                $q->select('practical_id')
                                    ->from('expedition_practical')
                                    ->where('expedition_id', $expedition->id);
                            })
                    )
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                    ])
                    ->mutateDataUsing(function (array $data): array {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();
                        $max = $expedition->practicals()->max('expedition_practical.sort_order');
                        $data['sort_order'] = ($max === null ? -1 : (int) $max) + 1;

                        return $data;
                    })
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ])
            ->toolbarActions([]);
    }
}
