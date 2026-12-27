<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExpeditionResource\Pages;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use App\Filament\Resources\ExpeditionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

    protected static string $relationship = 'storybookNodes';

    protected static ?string $title = 'Book';

    /**
     * @return Builder<StorybookNode>|HasMany<StorybookNode, Expedition>
     */
    public function getTreeQuery(): Builder|Relation
    {
        return $this->getRelationship()->with(['story', 'waypoint']);
    }

    public function tree(Tree $tree): Tree
    {
        $page = $this;

        return $tree
            ->fields([
                TextField::make('story_title')
                    ->formatStateUsing(function (mixed $state, Model $record): string {
                        /** @var StorybookNode $record */
                        return $record->story?->getTranslation('title', app()->getLocale()) ?? '—';
                    }),
                TextField::make('story_type')
                    ->formatStateUsing(function (mixed $state, Model $record): string {
                        /** @var StorybookNode $record */
                        $storyType = $record->story?->getAttribute('type');

                        if (! $storyType instanceof StoryType) {
                            return '—';
                        }

                        return ucfirst(str_replace('_', ' ', $storyType->value));
                    })
                    ->color('gray'),
                TextField::make('waypoint_name')
                    ->formatStateUsing(function (mixed $state, Model $record): string {
                        /** @var StorybookNode $record */
                        return $record->waypoint?->getTranslation('name', app()->getLocale()) ?? '';
                    })
                    ->color('gray'),
            ])
            ->maxDepth(3)
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(function (array $data) use ($page): array {
                        /** @var Expedition $expedition */
                        $expedition = $page->getOwnerRecord();

                        if (! empty($data['waypoint_id'])) {
                            abort_unless(
                                $expedition->waypoints()->where('waypoints.id', $data['waypoint_id'])->exists(),
                                403
                            );
                        }

                        unset($data['parent_id']);

                        return $data;
                    }),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, StorybookNode $record): void {
                        if ($record->children()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('Remove all child nodes first.')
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
            Select::make('story_id')
                ->label('Story')
                ->required()
                ->options(fn (): array => Story::orderBy('id')
                    ->get()
                    ->mapWithKeys(fn (Story $s): array => [
                        $s->id => $s->getTranslation('title', app()->getLocale()),
                    ])
                    ->toArray()
                )
                ->searchable(),

            Select::make('waypoint_id')
                ->label('Waypoint')
                ->nullable()
                ->options(function () use ($expedition): array {
                    return Waypoint::whereHas(
                        'expeditions',
                        fn (Builder $q) => $q->where('expeditions.id', $expedition->id)
                    )
                        ->get()
                        ->mapWithKeys(fn (Waypoint $w): array => [
                            $w->id => $w->getTranslation('name', app()->getLocale()),
                        ])
                        ->toArray();
                }),

            Select::make('parent_id')
                ->label('Parent node')
                ->nullable()
                ->hidden(fn (?StorybookNode $record): bool => $record !== null)
                ->options(function () use ($expedition): array {
                    return StorybookNode::where('expedition_id', $expedition->id)
                        ->where(fn (Builder $q) => $q
                            ->whereNull('parent_id')
                            ->orWhere(fn (Builder $q2) => $q2
                                ->whereNotNull('parent_id')
                                ->whereHas('parent', fn (Builder $q3) => $q3->whereNull('parent_id'))
                            )
                        )
                        ->with('story')
                        ->get()
                        ->mapWithKeys(fn (StorybookNode $n): array => [
                            $n->id => $n->story?->getTranslation('title', app()->getLocale()) ?? '(no story)',
                        ])
                        ->toArray();
                }),

            TextEntry::make('parent_label')
                ->label('Parent node')
                ->visible(fn (?StorybookNode $record): bool => $record !== null)
                ->state(fn (?StorybookNode $record): string => $record?->parent?->story?->getTranslation('title', app()->getLocale()) ?? 'Top level'
                ),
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

                    if (! empty($data['parent_id'])) {
                        abort_unless(
                            StorybookNode::where('expedition_id', $expedition->id)
                                ->where('id', $data['parent_id'])
                                ->exists(),
                            403
                        );
                    }

                    if (! empty($data['waypoint_id'])) {
                        abort_unless(
                            $expedition->waypoints()->where('waypoints.id', $data['waypoint_id'])->exists(),
                            403
                        );
                    }

                    $maxOrder = StorybookNode::where('expedition_id', $expedition->id)
                        ->where('parent_id', $data['parent_id'] ?? null)
                        ->max('sort_order');

                    $data['sort_order'] = ($maxOrder ?? 0) + 1;

                    return $data;
                }),
        ];
    }
}
