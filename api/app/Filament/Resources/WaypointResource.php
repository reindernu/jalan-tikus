<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Models\Story;
use App\Domains\Info\Models\Voice;
use App\Filament\Resources\WaypointResource\Pages\CreateWaypoint;
use App\Filament\Resources\WaypointResource\Pages\EditWaypoint;
use App\Filament\Resources\WaypointResource\Pages\ListWaypoints;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class WaypointResource extends Resource
{
    use Translatable;

    protected static ?string $model = Waypoint::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-map-pin';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            TextInput::make('coordinates')
                ->label('Coordinates (lat, lng)')
                ->placeholder('-8.6520, 115.2191')
                ->required()
                ->helperText('Paste as lat, lng — e.g. -8.6520, 115.2191')
                ->rules([
                    'required',
                    'regex:/^-?\d+\.?\d*,\s*-?\d+\.?\d*$/',
                    function () {
                        return function (string $attribute, mixed $value, \Closure $fail) {
                            if (! is_string($value) || ! str_contains($value, ',')) {
                                return;
                            }
                            [$lat, $lng] = array_map('trim', explode(',', $value, 2));
                            if ((float) $lat < -90 || (float) $lat > 90) {
                                $fail('Latitude must be between −90 and 90.');
                            }
                            if ((float) $lng < -180 || (float) $lng > 180) {
                                $fail('Longitude must be between −180 and 180.');
                            }
                        };
                    },
                ]),

            TextInput::make('slug')
                ->label('Slug')
                ->alphaDash()
                ->maxLength(255)
                ->unique(table: 'waypoints', column: 'slug', ignoreRecord: true)
                ->helperText('Leave blank to auto-generate from English name. Slugs do not change on rename.'),

            RichEditor::make('description')
                ->label('Description')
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

            Textarea::make('warning')
                ->label('Warning')
                ->maxLength(500)
                ->columnSpanFull(),

            TextInput::make('google_maps_url')
                ->label('Google Maps URL')
                ->url()
                ->maxLength(2048)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Waypoint $record) {
                        if ($record->expeditions()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This waypoint is used in one or more expeditions. Remove it from all expeditions first.')
                                ->send();

                            $action->halt();
                        }

                        if (Story::where('waypoint_id', $record->id)->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This waypoint has stories linked to it. Remove all waypoint stories first.')
                                ->send();

                            $action->halt();
                        }

                        if (Voice::where('waypoint_id', $record->id)->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This waypoint has voices linked to it. Remove all waypoint voices first.')
                                ->send();

                            $action->halt();
                        }
                    }),
                RestoreAction::make(),
            ])
            ->toolbarActions([])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWaypoints::route('/'),
            'create' => CreateWaypoint::route('/create'),
            'edit' => EditWaypoint::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
