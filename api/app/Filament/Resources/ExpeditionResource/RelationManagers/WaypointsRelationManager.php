<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\RelationManagers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\RelationManagers\Concerns\Translatable;

class WaypointsRelationManager extends RelationManager
{
    use Translatable;

    protected static string $relationship = 'waypoints';

    public function form(Schema $form): Schema
    {
        return $form->schema([
            TextInput::make('sort_order')
                ->label('Sort order')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0),

            TextInput::make('day')
                ->label('Day')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->nullable(),

            Toggle::make('is_overnight')
                ->label('Overnight stop')
                ->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('pivot.sort_order')
                    ->label('Order')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Name')
                    ->wrap(),

                TextColumn::make('pivot.day')
                    ->label('Day'),

                IconColumn::make('pivot.is_overnight')
                    ->label('Overnight')
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        TextInput::make('day')
                            ->label('Day')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->nullable(),
                        Toggle::make('is_overnight')
                            ->label('Overnight stop')
                            ->default(false),
                    ])
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                EditAction::make(),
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
