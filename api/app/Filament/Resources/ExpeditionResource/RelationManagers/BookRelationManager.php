<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\RelationManagers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Story\Models\Story;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BookRelationManager extends RelationManager
{
    protected static string $relationship = 'storybookNodes';

    protected static ?string $title = 'Book';

    public function form(Schema $form): Schema
    {
        return $form->schema([
            Select::make('story_id')
                ->label('Story')
                ->required()
                ->options(fn (): array => Story::orderBy('id')
                    ->get()
                    ->mapWithKeys(fn (Story $s) => [$s->id => $s->getTranslation('title', 'en')])
                    ->toArray()
                )
                ->searchable(),

            Select::make('parent_id')
                ->label('Parent node')
                ->nullable()
                ->options(function (RelationManager $livewire, ?StorybookNode $record): array {
                    /** @var Expedition $expedition */
                    $expedition = $livewire->getOwnerRecord();

                    $excludedIds = [];
                    if ($record instanceof StorybookNode && $record->id) {
                        $excludedIds = static::getDescendantIds($record);
                        $excludedIds[] = $record->id;
                    }

                    return StorybookNode::where('expedition_id', $expedition->id)
                        ->when($excludedIds !== [], fn ($q) => $q->whereNotIn('id', $excludedIds))
                        ->with('story')
                        ->get()
                        ->mapWithKeys(fn (StorybookNode $n) => [
                            $n->id => $n->story?->getTranslation('title', 'en') ?? '(no story)',
                        ])
                        ->toArray();
                }),

            Select::make('waypoint_id')
                ->label('Waypoint')
                ->nullable()
                ->options(function (RelationManager $livewire): array {
                    /** @var Expedition $expedition */
                    $expedition = $livewire->getOwnerRecord();

                    return Waypoint::whereHas('expeditions', fn ($q) => $q->where('expeditions.id', $expedition->id))
                        ->get()
                        ->mapWithKeys(fn (Waypoint $w) => [
                            $w->id => $w->getTranslation('name', 'en'),
                        ])
                        ->toArray();
                }),

            TextInput::make('sort_order')
                ->label('Sort order')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('story_title')
                    ->label('Story')
                    ->getStateUsing(fn (StorybookNode $record): string => $record->story?->getTranslation('title', 'en') ?? ''
                    )
                    ->wrap(),

                TextColumn::make('parent_title')
                    ->label('Parent')
                    ->getStateUsing(fn (StorybookNode $record): string => $record->parent?->story?->getTranslation('title', 'en') ?? ''
                    )
                    ->wrap(),

                TextColumn::make('waypoint_name')
                    ->label('Waypoint')
                    ->getStateUsing(fn (StorybookNode $record): string => $record->waypoint?->getTranslation('name', 'en') ?? ''
                    ),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, StorybookNode $record) {
                        if ($record->children()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This node has children. Remove all child nodes first.')
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }

    /** @return array<string> */
    protected static function getDescendantIds(StorybookNode $node): array
    {
        $children = StorybookNode::where('parent_id', $node->id)->get();
        $ids = $children->pluck('id')->toArray();

        foreach ($children as $child) {
            $ids = array_merge($ids, static::getDescendantIds($child));
        }

        return $ids;
    }
}
