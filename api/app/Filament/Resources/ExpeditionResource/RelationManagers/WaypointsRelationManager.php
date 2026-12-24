<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\RelationManagers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Resources\RelationManagers\Concerns\Translatable;

class WaypointsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'waypoints';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Waypoint $record): string => $record->getTranslation('name', 'en'))
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('pivot.sort_order')
                    ->label('Order')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Name')
                    ->wrap(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(
                        fn (Builder $query, ?string $search): Builder => filled($search)
                            ? $query->whereRaw("name->>'en' ilike ?", ['%'.$search.'%'])
                            : $query
                    )
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                    ])
                    ->mutateDataUsing(function (array $data): array {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();
                        $max = $expedition->waypoints()->max('expedition_waypoint.sort_order');
                        $data['sort_order'] = ($max === null ? -1 : (int) $max) + 1;

                        return $data;
                    })
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make()
                    ->before(function (DetachAction $action, Waypoint $record) {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        if (StorybookNode::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->exists()
                        ) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot remove')
                                ->body('This waypoint is used by a book node in this expedition. Remove the book node first.')
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
