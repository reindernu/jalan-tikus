<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Expedition\Models\Expedition;
use App\Filament\Resources\ExpeditionResource\Pages\BookPage;
use App\Filament\Resources\ExpeditionResource\Pages\CreateExpedition;
use App\Filament\Resources\ExpeditionResource\Pages\EditExpedition;
use App\Filament\Resources\ExpeditionResource\Pages\ListExpeditions;
use App\Filament\Resources\ExpeditionResource\RelationManagers\PracticalsRelationManager;
use App\Filament\Resources\ExpeditionResource\RelationManagers\WaypointsRelationManager;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class ExpeditionResource extends Resource
{
    use Translatable;

    protected static ?string $model = Expedition::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-map';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            TextInput::make('slug')
                ->label('Slug')
                ->alphaDash()
                ->maxLength(255)
                ->unique(table: 'expeditions', column: 'slug', ignoreRecord: true)
                ->helperText('Leave blank to auto-generate from English title. Slugs do not change on rename.'),

            Textarea::make('tagline')
                ->label('Tagline')
                ->required()
                ->maxLength(500)
                ->columnSpanFull(),

            Textarea::make('summary')
                ->label('Summary')
                ->required()
                ->columnSpanFull(),

            Select::make('transport')
                ->label('Transport')
                ->required()
                ->options(collect(Transport::cases())->mapWithKeys(
                    fn (Transport $t) => [$t->value => ucfirst($t->value)]
                )),

            TextInput::make('days')
                ->label('Days')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(1),

            TextInput::make('distance_km')
                ->label('Distance (km)')
                ->required()
                ->numeric()
                ->integer()
                ->minValue(0),

            Select::make('difficulty')
                ->label('Difficulty')
                ->required()
                ->options(collect(Difficulty::cases())->mapWithKeys(
                    fn (Difficulty $d) => [$d->value => ucfirst($d->value)]
                )),

            Textarea::make('best_season')
                ->label('Best season')
                ->maxLength(500),

            Textarea::make('start_area')
                ->label('Start area')
                ->required()
                ->maxLength(500),

            Select::make('status')
                ->label('Status')
                ->required()
                ->options(collect(ExpeditionStatus::cases())->mapWithKeys(
                    fn (ExpeditionStatus $s) => [$s->value => ucfirst($s->value)]
                )),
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

                TextColumn::make('transport')
                    ->label('Transport')
                    ->badge(),

                TextColumn::make('days')
                    ->label('Days'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ExpeditionStatus::cases())->mapWithKeys(
                        fn (ExpeditionStatus $s) => [$s->value => ucfirst($s->value)]
                    )),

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

    /** @return array<class-string> */
    public static function getRelations(): array
    {
        return [
            WaypointsRelationManager::class,
            PracticalsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpeditions::route('/'),
            'create' => CreateExpedition::route('/create'),
            'edit' => EditExpedition::route('/{record}/edit'),
            'book' => BookPage::route('/{record}/book'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
