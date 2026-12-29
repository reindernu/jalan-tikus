<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\RelationManagers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
            ->afterReordering(fn () => Notification::make()->success()->title(__('Order saved'))->send())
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
                Action::make('add_story')
                    ->label(function (Waypoint $record): string {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        return Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->exists() ? 'Edit story' : 'Add story';
                    })
                    ->icon('heroicon-o-document-plus')
                    ->fillForm(function (Waypoint $record): array {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();
                        $story = Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->first();

                        if ($story === null) {
                            return ['status' => StoryStatus::Draft->value];
                        }

                        $status = $story->getAttribute('status');

                        return [
                            'title' => $story->getTranslation('title', 'en'),
                            'body' => $story->getTranslation('body', 'en'),
                            'status' => $status instanceof StoryStatus ? $status->value : StoryStatus::Draft->value,
                        ];
                    })
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(255),

                        RichEditor::make('body')
                            ->label('Body')
                            ->columnSpanFull()
                            ->disableToolbarButtons(['attachFiles'])
                            ->mentions([
                                MentionProvider::make('@')
                                    ->getSearchResultsUsing(function (string $search): array {
                                        return Waypoint::query()
                                            ->when($search, fn ($q) => $q->whereRaw("name->>'en' ilike ?", ["%{$search}%"]))
                                            ->limit(10)
                                            ->get()
                                            ->mapWithKeys(fn (Waypoint $w): array => [
                                                (string) $w->id => $w->getTranslation('name', app()->getLocale()),
                                            ])
                                            ->toArray();
                                    })
                                    ->getLabelsUsing(static function (array $ids): array {
                                        /** @var array<string, string> $labels */
                                        $labels = Waypoint::whereIn('id', $ids)
                                            ->get()
                                            ->mapWithKeys(fn (Waypoint $w) => [
                                                (string) $w->id => $w->getTranslation('name', app()->getLocale()),
                                            ])
                                            ->toArray();

                                        return $labels;
                                    }),
                            ]),

                        Select::make('status')
                            ->label('Status')
                            ->required()
                            ->options(collect(StoryStatus::cases())->mapWithKeys(
                                fn (StoryStatus $s) => [$s->value => ucfirst($s->value)]
                            ))
                            ->default(StoryStatus::Draft->value),
                    ])
                    ->action(function (Waypoint $record, array $data): void {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        $story = Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->first();

                        if ($story !== null) {
                            $story->update([
                                'title' => ['en' => $data['title']],
                                'body' => ['en' => $data['body'] ?? null],
                                'status' => $data['status'],
                            ]);
                            Notification::make()->success()->title('Story updated')->send();
                        } else {
                            $maxOrder = Story::where('expedition_id', $expedition->id)
                                ->where('waypoint_id', $record->id)
                                ->max('sort_order');

                            Story::create([
                                'expedition_id' => $expedition->id,
                                'waypoint_id' => $record->id,
                                'parent_id' => null,
                                'sort_order' => ($maxOrder ?? -1) + 1,
                                'title' => ['en' => $data['title']],
                                'body' => ['en' => $data['body'] ?? null],
                                'status' => $data['status'],
                            ]);
                            Notification::make()->success()->title('Story added')->send();
                        }
                    }),

                Action::make('delete_story')
                    ->label('Delete story')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (Waypoint $record): bool {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        return Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->exists();
                    })
                    ->action(function (Waypoint $record): void {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->delete();

                        Notification::make()->success()->title('Story deleted')->send();
                    }),

                DetachAction::make()
                    ->before(function (DetachAction $action, Waypoint $record) {
                        /** @var Expedition $expedition */
                        $expedition = $this->getOwnerRecord();

                        if (Story::where('expedition_id', $expedition->id)
                            ->where('waypoint_id', $record->id)
                            ->exists()
                        ) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot remove')
                                ->body('This waypoint has stories in this expedition. Remove the waypoint stories first.')
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
