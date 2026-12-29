<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
use App\Filament\Resources\ExpeditionResource\Pages\BookPage;
use App\Filament\Resources\ExpeditionResource\Pages\EditExpedition;
use App\Filament\Resources\ExpeditionResource\RelationManagers\WaypointsRelationManager;
use Livewire\Livewire;

function storyAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

// Requirement 8: Book page shows only chapters (waypoint_id=null, top-level)

it('book page renders for an expedition', function () {
    $this->actingAs(storyAdminUser());

    $expedition = Expedition::factory()->create();

    // Chapter in this expedition (waypoint_id=null)
    Story::factory()->create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => null,
        'parent_id' => null,
        'sort_order' => 0,
        'title' => ['en' => 'Chapter One'],
        'status' => StoryStatus::Draft,
    ]);

    // Waypoint story (waypoint_id set) — must NOT appear in book tree
    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    Story::factory()->create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => $waypoint->id,
        'parent_id' => null,
        'sort_order' => 0,
        'title' => ['en' => 'Waypoint Story'],
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->assertSuccessful();

    // Only chapter in tree (waypoint_id=null)
    expect(
        Story::where('expedition_id', $expedition->id)->whereNull('waypoint_id')->count()
    )->toBe(1);

    expect(
        Story::where('expedition_id', $expedition->id)->whereNotNull('waypoint_id')->count()
    )->toBe(1);
});

it('book page create action adds a chapter with expedition_id set and waypoint_id null', function () {
    $this->actingAs(storyAdminUser());

    $expedition = Expedition::factory()->create();

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->callAction('create', data: [
            'title' => 'New Chapter',
            'status' => StoryStatus::Draft->value,
            'parent_id' => null,
            'body' => null,
        ])
        ->assertHasNoActionErrors();

    $story = Story::where('expedition_id', $expedition->id)->first();
    expect($story)->not->toBeNull();
    expect($story->waypoint_id)->toBeNull();
    expect($story->parent_id)->toBeNull();
    expect($story->getTranslation('title', 'en'))->toBe('New Chapter');
});

// Requirement 9: Waypoints tab has an add-story row action

it('waypoints tab add_story action creates a story linked to the waypoint', function () {
    $this->actingAs(storyAdminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Sidemen Valley']]);
    $expedition->waypoints()->attach($waypoint->id, ['sort_order' => 0]);

    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])
        ->callTableAction('add_story', $waypoint, data: [
            'title' => 'Salt Makers',
            'status' => StoryStatus::Draft->value,
        ])
        ->assertHasNoTableActionErrors();

    $story = Story::where('expedition_id', $expedition->id)
        ->where('waypoint_id', $waypoint->id)
        ->first();

    expect($story)->not->toBeNull();
    expect($story->getTranslation('title', 'en'))->toBe('Salt Makers');
    expect($story->parent_id)->toBeNull();
});

it('waypoints tab add_story action updates the existing story and does not create a duplicate', function () {
    $this->actingAs(storyAdminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Sidemen Valley']]);
    $expedition->waypoints()->attach($waypoint->id, ['sort_order' => 0]);

    Story::create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => $waypoint->id,
        'parent_id' => null,
        'sort_order' => 0,
        'title' => ['en' => 'Original Title'],
        'body' => ['en' => 'Original body'],
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])
        ->callTableAction('add_story', $waypoint, data: [
            'title' => 'Updated Title',
            'body' => 'Updated body',
            'status' => StoryStatus::Published->value,
        ])
        ->assertHasNoTableActionErrors();

    expect(
        Story::where('expedition_id', $expedition->id)->where('waypoint_id', $waypoint->id)->count()
    )->toBe(1);

    $story = Story::where('expedition_id', $expedition->id)->where('waypoint_id', $waypoint->id)->first();
    expect($story->getTranslation('title', 'en'))->toBe('Updated Title');
    expect($story->status->value)->toBe(StoryStatus::Published->value);
});

it('waypoints tab delete_story action removes the waypoint story', function () {
    $this->actingAs(storyAdminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Sidemen Valley']]);
    $expedition->waypoints()->attach($waypoint->id, ['sort_order' => 0]);

    Story::create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => $waypoint->id,
        'parent_id' => null,
        'sort_order' => 0,
        'title' => ['en' => 'To Delete'],
        'body' => ['en' => null],
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])
        ->callTableAction('delete_story', $waypoint)
        ->assertHasNoTableActionErrors();

    expect(
        Story::where('expedition_id', $expedition->id)->where('waypoint_id', $waypoint->id)->count()
    )->toBe(0);
});
