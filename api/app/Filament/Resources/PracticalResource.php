<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Practical;
use App\Filament\Resources\PracticalResource\Pages\CreatePractical;
use App\Filament\Resources\PracticalResource\Pages\EditPractical;
use App\Filament\Resources\PracticalResource\Pages\ListPracticals;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class PracticalResource extends Resource
{
    use Translatable;

    protected static ?string $model = Practical::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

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
                )),

            Toggle::make('add_to_every_expedition')
                ->label('Add to every expedition')
                ->helperText('When switched on, this practical is automatically appended to all expeditions.'),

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

                IconColumn::make('add_to_every_expedition')
                    ->label('Every expedition')
                    ->boolean(),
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
            'index' => ListPracticals::route('/'),
            'create' => CreatePractical::route('/create'),
            'edit' => EditPractical::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
