<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Voice;
use App\Filament\Resources\VoiceResource\Pages\CreateVoice;
use App\Filament\Resources\VoiceResource\Pages\EditVoice;
use App\Filament\Resources\VoiceResource\Pages\ListVoices;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class VoiceResource extends Resource
{
    use Translatable;

    protected static ?string $model = Voice::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-microphone';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            Select::make('status')
                ->label('Status')
                ->required()
                ->options(collect(StoryStatus::cases())->mapWithKeys(
                    fn (StoryStatus $s) => [$s->value => ucfirst($s->value)]
                ))
                ->live(),

            Section::make('Location')
                ->schema([
                    ToggleButtons::make('location_type')
                        ->label('Where is this voice?')
                        ->options([
                            'waypoint' => 'At a waypoint',
                            'area' => 'In an area',
                        ])
                        ->required()
                        ->inline()
                        ->live()
                        ->columnSpanFull(),

                    Select::make('waypoint_id')
                        ->label('Waypoint')
                        ->nullable()
                        ->required()
                        ->options(fn (): array => Waypoint::orderByRaw("name->>'en'")
                            ->get()
                            ->mapWithKeys(fn (Waypoint $w): array => [
                                (string) $w->id => $w->getTranslation('name', app()->getLocale()),
                            ])
                            ->toArray()
                        )
                        ->searchable()
                        ->visible(fn (Get $get): bool => $get('location_type') === 'waypoint')
                        ->columnSpanFull(),

                    TextInput::make('coordinates')
                        ->label('Coordinates (lat, lng)')
                        ->placeholder('-8.6520, 115.2191')
                        ->required()
                        ->helperText('Enter as lat, lng — e.g. -8.6520, 115.2191.')
                        ->rules([
                            fn () => function (string $attribute, mixed $value, \Closure $fail) {
                                if (! is_string($value) || empty($value)) {
                                    return;
                                }
                                if (! str_contains($value, ',')) {
                                    $fail('Format must be lat, lng.');

                                    return;
                                }
                                [$lat, $lng] = array_map('trim', explode(',', $value, 2));
                                if ((float) $lat < -90 || (float) $lat > 90) {
                                    $fail('Latitude must be between −90 and 90.');
                                }
                                if ((float) $lng < -180 || (float) $lng > 180) {
                                    $fail('Longitude must be between −180 and 180.');
                                }
                            },
                        ])
                        ->visible(fn (Get $get): bool => $get('location_type') === 'area'),

                    TextInput::make('radius_m')
                        ->label('Radius (m)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->default(1500)
                        ->visible(fn (Get $get): bool => $get('location_type') === 'area'),
                ])
                ->columns(2),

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

            Section::make('Contributor')
                ->schema([
                    TextInput::make('contributor_name')
                        ->label('Name')
                        ->maxLength(255),

                    Textarea::make('contributor_description')
                        ->label('Description')
                        ->maxLength(500),

                    Select::make('spoken_language')
                        ->label('Spoken language')
                        ->options([
                            'ban' => 'Balinese (ban)',
                            'id' => 'Indonesian (id)',
                            'en' => 'English (en)',
                        ]),

                    DateTimePicker::make('consent_at')
                        ->label('Consent at')
                        ->timezone('UTC')
                        ->required(fn (Get $get): bool => $get('status') === StoryStatus::Published->value),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Title')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                TextColumn::make('waypoint_id')
                    ->label('Location')
                    ->formatStateUsing(function (?string $state, Voice $record): string {
                        if ($state !== null) {
                            $waypoint = Waypoint::find($state);

                            return $waypoint?->getTranslation('name', 'en') ?? '—';
                        }

                        return $record->location !== null ? 'Area' : '—';
                    }),

                TextColumn::make('contributor_name')
                    ->label('Contributor'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([])
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVoices::route('/'),
            'create' => CreateVoice::route('/create'),
            'edit' => EditVoice::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
