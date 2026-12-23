<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Story\Enums\StoryStatus;
use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use App\Filament\Resources\StoryResource\Pages\CreateStory;
use App\Filament\Resources\StoryResource\Pages\EditStory;
use App\Filament\Resources\StoryResource\Pages\ListStories;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class StoryResource extends Resource
{
    use Translatable;

    protected static ?string $model = Story::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-document-text';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Select::make('type')
                ->label('Type')
                ->required()
                ->options(collect(StoryType::cases())->mapWithKeys(
                    fn (StoryType $t) => [$t->value => ucwords(str_replace('_', ' ', $t->value))]
                ))
                ->live(),

            Select::make('status')
                ->label('Status')
                ->required()
                ->options(collect(StoryStatus::cases())->mapWithKeys(
                    fn (StoryStatus $s) => [$s->value => ucfirst($s->value)]
                ))
                ->live(),

            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            MarkdownEditor::make('body')
                ->label('Body')
                ->columnSpanFull(),

            Textarea::make('excerpt')
                ->label('Excerpt')
                ->maxLength(500)
                ->columnSpanFull(),

            Section::make('Local Voice')
                ->schema([
                    TextInput::make('contributor_name')
                        ->label('Contributor name')
                        ->maxLength(255),

                    Textarea::make('contributor_description')
                        ->label('Contributor description')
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
                        ->required(fn (Get $get): bool => $get('type') === StoryType::LocalVoice->value &&
                            $get('status') === StoryStatus::Published->value
                        ),
                ])
                ->visible(fn (Get $get): bool => $get('type') === StoryType::LocalVoice->value)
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

                TextColumn::make('type')
                    ->label('Type')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(StoryType::cases())->mapWithKeys(
                        fn (StoryType $t) => [$t->value => ucwords(str_replace('_', ' ', $t->value))]
                    )),

                SelectFilter::make('status')
                    ->options(collect(StoryStatus::cases())->mapWithKeys(
                        fn (StoryStatus $s) => [$s->value => ucfirst($s->value)]
                    )),

                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Story $record) {
                        if (StorybookNode::where('story_id', $record->id)->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This story is used in a book. Remove it from all books first.')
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
            'index' => ListStories::route('/'),
            'create' => CreateStory::route('/create'),
            'edit' => EditStory::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
