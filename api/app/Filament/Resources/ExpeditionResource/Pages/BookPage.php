<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\Pages;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
use App\Filament\Resources\ExpeditionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\MentionProvider;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Openplain\FilamentTreeView\Fields\TextField;
use Openplain\FilamentTreeView\Resources\Pages\TreeRelationPage;
use Openplain\FilamentTreeView\Tree;

class BookPage extends TreeRelationPage
{
    protected static string $resource = ExpeditionResource::class;

    protected static string $relationship = 'stories';

    protected static ?string $title = 'Book';

    /**
     * @return Builder<Story>|HasMany<Story, Expedition>
     */
    public function getTreeQuery(): Builder|Relation
    {
        return $this->getRelationship()->whereNull('waypoint_id');
    }

    /** @param array<int, array<string, mixed>> $moves */
    public function reorderTree(array $moves): void
    {
        if (empty($moves)) {
            return;
        }
        parent::reorderTree($moves);
        Notification::make()
            ->success()
            ->title(__('Order saved'))
            ->send();
    }

    public function tree(Tree $tree): Tree
    {
        return $tree
            ->autoSave()
            ->fields([
                TextField::make('title')
                    ->formatStateUsing(function (mixed $state, Model $record): string {
                        /** @var Story $record */
                        return $record->getTranslation('title', app()->getLocale());
                    }),
                TextField::make('status')
                    ->formatStateUsing(function (mixed $state, Model $record): string {
                        /** @var Story $record */
                        $status = $record->getAttribute('status');

                        return $status instanceof StoryStatus ? ucfirst($status->value) : '—';
                    })
                    ->color('gray'),
            ])
            ->maxDepth(2)
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        if (isset($data['title']) && is_string($data['title'])) {
                            $data['title'] = ['en' => $data['title']];
                        }
                        if (array_key_exists('body', $data)) {
                            $data['body'] = ['en' => $data['body']];
                        }
                        unset($data['parent_id']);

                        return $data;
                    }),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, Story $record): void {
                        if ($record->children()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('Remove all child stories first.')
                                ->send();
                            $action->halt();
                        }
                    }),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var Expedition $expedition */
        $expedition = $this->getOwnerRecord();

        return $schema->schema([
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255),

            Select::make('status')
                ->label('Status')
                ->required()
                ->options(collect(StoryStatus::cases())->mapWithKeys(
                    fn (StoryStatus $s) => [$s->value => ucfirst($s->value)]
                ))
                ->default(StoryStatus::Draft->value),

            Select::make('parent_id')
                ->label('Parent chapter')
                ->nullable()
                ->hidden(fn (?Story $record): bool => $record !== null)
                ->options(function () use ($expedition): array {
                    return Story::where('expedition_id', $expedition->id)
                        ->whereNull('parent_id')
                        ->whereNull('waypoint_id')
                        ->get()
                        ->mapWithKeys(fn (Story $s): array => [
                            $s->id => $s->getTranslation('title', app()->getLocale()),
                        ])
                        ->toArray();
                }),

            TextEntry::make('parent_chapter')
                ->label('Parent chapter')
                ->visible(fn (?Story $record): bool => $record !== null)
                ->state(fn (?Story $record): string => $record?->parent?->getTranslation('title', app()->getLocale()) ?? 'Top level'
                ),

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

    protected function getHeaderActions(): array
    {
        $page = $this;

        return [
            Action::make('back_to_expedition')
                ->label('Back to expedition')
                ->url(fn (): string => ExpeditionResource::getUrl('edit', ['record' => $this->getOwnerRecord()]))
                ->icon('heroicon-o-arrow-left')
                ->color('gray'),
            CreateAction::make()
                ->mutateDataUsing(function (array $data) use ($page): array {
                    /** @var Expedition $expedition */
                    $expedition = $page->getOwnerRecord();

                    $data['title'] = ['en' => $data['title'] ?? ''];

                    if (array_key_exists('body', $data)) {
                        $data['body'] = ['en' => $data['body']];
                    }

                    $data['waypoint_id'] = null;

                    $maxOrder = Story::where('expedition_id', $expedition->id)
                        ->whereNull('waypoint_id')
                        ->where('parent_id', $data['parent_id'] ?? null)
                        ->max('sort_order');

                    $data['sort_order'] = ($maxOrder ?? -1) + 1;

                    return $data;
                }),
        ];
    }
}
