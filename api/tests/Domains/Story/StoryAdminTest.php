<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Story\Enums\StoryStatus;
use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use App\Filament\Resources\StoryResource;
use App\Filament\Resources\StoryResource\Pages\CreateStory;
use App\Filament\Resources\StoryResource\Pages\EditStory;
use App\Filament\Resources\StoryResource\Pages\ListStories;
use Livewire\Livewire;

function storyAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

// — Story create —

it('admin can create a story through the admin create page', function () {
    $this->actingAs(storyAdminUser());

    Livewire::test(CreateStory::class)
        ->fillForm([
            'type' => StoryType::Chapter->value,
            'status' => StoryStatus::Draft->value,
            'title' => 'A tale of two temples',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Story::count())->toBe(1);
});

// — Consent rule —

it('consent_at is required for local_voice stories in published status', function () {
    $this->actingAs(storyAdminUser());

    Livewire::test(CreateStory::class)
        ->fillForm([
            'type' => StoryType::LocalVoice->value,
            'status' => StoryStatus::Published->value,
            'title' => 'Local voice story',
            'consent_at' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['consent_at']);
});

it('consent_at is not required for local_voice stories in draft status', function () {
    $this->actingAs(storyAdminUser());

    Livewire::test(CreateStory::class)
        ->fillForm([
            'type' => StoryType::LocalVoice->value,
            'status' => StoryStatus::Draft->value,
            'title' => 'Draft local voice',
            'consent_at' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors(['consent_at']);
});

it('consent_at is not required for non-local-voice stories in published status', function () {
    $this->actingAs(storyAdminUser());

    Livewire::test(CreateStory::class)
        ->fillForm([
            'type' => StoryType::Chapter->value,
            'status' => StoryStatus::Published->value,
            'title' => 'Published narrative',
            'consent_at' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors(['consent_at']);
});

// — Redirects —

it('creating a story redirects to the story list', function () {
    $this->actingAs(storyAdminUser());

    Livewire::test(CreateStory::class)
        ->fillForm([
            'type' => StoryType::Chapter->value,
            'status' => StoryStatus::Draft->value,
            'title' => 'Redirect test story',
        ])
        ->call('create')
        ->assertRedirect(StoryResource::getUrl('index'));
});

it('editing a story redirects to the story list', function () {
    $this->actingAs(storyAdminUser());

    $story = Story::factory()->create();

    Livewire::test(EditStory::class, ['record' => $story->getRouteKey()])
        ->call('save')
        ->assertRedirect(StoryResource::getUrl('index'));
});

// — Story delete guard —

it('admin cannot delete a story that is used in a book node', function () {
    $this->actingAs(storyAdminUser());

    $story = Story::factory()->create();
    $expedition = Expedition::factory()->create();
    StorybookNode::create([
        'expedition_id' => $expedition->id,
        'story_id' => $story->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'sort_order' => 0,
    ]);

    Livewire::test(ListStories::class)
        ->callTableAction('delete', $story);

    expect(Story::withTrashed()->find($story->id))->not->toBeNull()
        ->and(Story::find($story->id))->not->toBeNull(); // not soft-deleted
});
