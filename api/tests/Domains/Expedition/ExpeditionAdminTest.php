<?php

declare(strict_types=1);

use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Story;
use App\Filament\Resources\ExpeditionResource;
use App\Filament\Resources\ExpeditionResource\Pages\BookPage;
use App\Filament\Resources\ExpeditionResource\Pages\CreateExpedition;
use App\Filament\Resources\ExpeditionResource\Pages\EditExpedition;
use App\Filament\Resources\ExpeditionResource\RelationManagers\PracticalsRelationManager;
use App\Filament\Resources\ExpeditionResource\RelationManagers\WaypointsRelationManager;
use App\Filament\Resources\WaypointResource;
use App\Filament\Resources\WaypointResource\Pages\CreateWaypoint;
use App\Filament\Resources\WaypointResource\Pages\EditWaypoint;
use App\Filament\Resources\WaypointResource\Pages\ListWaypoints;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function adminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

// — Expedition edit renders relation managers —

it('expedition edit page registers two relation managers', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();

    $page = Livewire::test(EditExpedition::class, ['record' => $expedition->getRouteKey()]);

    $managers = $page->instance()->getCachedRelationManagers();

    expect($managers)->toHaveCount(2)
        ->and(array_values($managers))->toContain(WaypointsRelationManager::class)
        ->and(array_values($managers))->toContain(PracticalsRelationManager::class);
});

// — Waypoint create —

it('admin can create a waypoint through the admin create page', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Ubud',
            'coordinates' => '-8.5069, 115.2625',
            'slug' => 'ubud',
            'google_maps_url' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Waypoint::where('slug', 'ubud')->exists())->toBeTrue();
});

it('waypoint blank slug is generated from the English name', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Pura Lempuyang',
            'coordinates' => '-8.3889, 115.6319',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Waypoint::where('slug', 'pura-lempuyang')->exists())->toBeTrue();
});

it('waypoint typed slug is kept as typed', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Pura Lempuyang',
            'coordinates' => '-8.3889, 115.6319',
            'slug' => 'lempuyang-temple',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Waypoint::where('slug', 'lempuyang-temple')->exists())->toBeTrue();
});

it('warning saved through the waypoint form is stored under the en locale', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Jatiluwih',
            'coordinates' => '-8.3673, 115.1333',
            'slug' => 'jatiluwih',
            'warning' => 'Road narrows after the rice terraces.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $waypoint = Waypoint::where('slug', 'jatiluwih')->first();
    expect($waypoint)->not->toBeNull()
        ->and($waypoint->getTranslation('warning', 'en'))->toBe('Road narrows after the rice terraces.');
});

it('waypoint coordinates must have lat in −90..90 and lng in −180..180', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Bad Point',
            'coordinates' => '99.0, 115.2625',
            'slug' => 'bad-point',
        ])
        ->call('create')
        ->assertHasFormErrors(['coordinates']);
});

// — Expedition create —

it('admin can create an expedition through the admin create page', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateExpedition::class)
        ->fillForm([
            'title' => 'North Bali Loop',
            'slug' => 'north-bali-loop',
            'tagline' => 'A great ride',
            'summary' => 'Go north.',
            'transport' => Transport::Motorbike->value,
            'days' => 3,
            'distance_km' => 150,
            'difficulty' => Difficulty::Moderate->value,
            'start_area' => 'Denpasar',
            'status' => ExpeditionStatus::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Expedition::where('slug', 'north-bali-loop')->exists())->toBeTrue();
});

it('expedition blank slug is generated from the English title', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateExpedition::class)
        ->fillForm([
            'title' => 'East Bali Loop',
            'tagline' => 'Go east.',
            'summary' => 'Head east.',
            'transport' => Transport::Motorbike->value,
            'days' => 2,
            'distance_km' => 100,
            'difficulty' => Difficulty::Easy->value,
            'start_area' => 'Klungkung',
            'status' => ExpeditionStatus::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Expedition::where('slug', 'east-bali-loop')->exists())->toBeTrue();
});

it('expedition typed slug is kept as typed', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateExpedition::class)
        ->fillForm([
            'title' => 'East Bali Loop',
            'slug' => 'east-loop',
            'tagline' => 'Go east.',
            'summary' => 'Head east.',
            'transport' => Transport::Motorbike->value,
            'days' => 2,
            'distance_km' => 100,
            'difficulty' => Difficulty::Easy->value,
            'start_area' => 'Klungkung',
            'status' => ExpeditionStatus::Draft->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Expedition::where('slug', 'east-loop')->exists())->toBeTrue();
});

it('creating an expedition with published status sets published_at', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateExpedition::class)
        ->fillForm([
            'title' => 'Published Route',
            'slug' => 'published-route',
            'tagline' => 'Live now',
            'summary' => 'Go somewhere.',
            'transport' => Transport::Motorbike->value,
            'days' => 1,
            'distance_km' => 50,
            'difficulty' => Difficulty::Easy->value,
            'start_area' => 'Kuta',
            'status' => ExpeditionStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $expedition = Expedition::where('slug', 'published-route')->first();
    expect($expedition)->not->toBeNull()
        ->and($expedition->published_at)->not->toBeNull();
});

// — Waypoints relation manager —

it('admin can attach a waypoint to an expedition', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create();

    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])
        ->callTableAction('attach', data: [
            'recordId' => $waypoint->id,
        ])
        ->assertHasNoTableActionErrors();

    expect($expedition->waypoints()->where('waypoints.id', $waypoint->id)->exists())->toBeTrue();
});

it('two waypoints get consecutive sort orders when attached', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint1 = Waypoint::factory()->create();
    $waypoint2 = Waypoint::factory()->create();

    $manager = Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ]);

    $manager->callTableAction('attach', data: ['recordId' => $waypoint1->id]);
    $manager->callTableAction('attach', data: ['recordId' => $waypoint2->id]);

    $order1 = (int) $expedition->waypoints()->where('waypoints.id', $waypoint1->id)->first()->pivot->sort_order;
    $order2 = (int) $expedition->waypoints()->where('waypoints.id', $waypoint2->id)->first()->pivot->sort_order;

    expect($order1)->toBe(0)->and($order2)->toBe(1);
});

it('waypoints can be reordered by dragging', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint1 = Waypoint::factory()->create();
    $waypoint2 = Waypoint::factory()->create();
    $expedition->waypoints()->attach($waypoint1, ['sort_order' => 0]);
    $expedition->waypoints()->attach($waypoint2, ['sort_order' => 1]);

    $manager = Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ]);
    // waypoint2 moved to first position — expect its sort_order to be lower than waypoint1's
    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])->call('reorderTable', [$waypoint2->id, $waypoint1->id]);

    $pivot = DB::table('expedition_waypoint')
        ->where('expedition_id', $expedition->id)
        ->get(['waypoint_id', 'sort_order'])
        ->keyBy('waypoint_id');

    expect((int) $pivot[$waypoint2->id]->sort_order)
        ->toBeLessThan((int) $pivot[$waypoint1->id]->sort_order);
});

it('admin cannot remove a waypoint from an expedition that is used in a book node', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create();
    $expedition->waypoints()->attach($waypoint, ['sort_order' => 0]);
    Story::create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => $waypoint->id,
        'title' => ['en' => 'Test'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 0,
    ]);

    Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])
        ->callTableAction('detach', $waypoint);

    // Waypoint must still be attached (action was halted)
    expect($expedition->waypoints()->where('waypoints.id', $waypoint->id)->exists())->toBeTrue();
});

// — Book page —

it('admin can create a book node via BookPage', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->callAction('create', data: [
            'title' => 'Chapter One',
            'status' => StoryStatus::Draft->value,
            'parent_id' => null,
        ])
        ->assertHasNoActionErrors();

    expect(Story::where('expedition_id', $expedition->id)
        ->whereNull('waypoint_id')
        ->where('status', StoryStatus::Draft->value)
        ->exists()
    )->toBeTrue();
});

it('new book node gets sort_order after last sibling', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();

    Story::create([
        'expedition_id' => $expedition->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'title' => ['en' => 'First'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 1,
    ]);

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->callAction('create', data: [
            'title' => 'Second',
            'status' => StoryStatus::Draft->value,
            'parent_id' => null,
        ])
        ->assertHasNoActionErrors();

    $node2 = Story::where('expedition_id', $expedition->id)
        ->whereNull('waypoint_id')
        ->whereNull('parent_id')
        ->where('sort_order', 2)
        ->first();

    expect($node2)->not->toBeNull()
        ->and((int) $node2->sort_order)->toBe(2);
});

it('admin cannot delete a book node that has children', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $parent = Story::create([
        'expedition_id' => $expedition->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'title' => ['en' => 'Parent Chapter'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 0,
    ]);
    Story::create([
        'expedition_id' => $expedition->id,
        'parent_id' => $parent->id,
        'waypoint_id' => null,
        'title' => ['en' => 'Child Chapter'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 0,
    ]);

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->callAction([
            'name' => 'delete',
            'context' => ['recordKey' => $parent->getRouteKey()],
        ]);

    expect(Story::find($parent->id))->not->toBeNull();
});

it('book page tree can be reordered', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $node1 = Story::create([
        'expedition_id' => $expedition->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'title' => ['en' => 'Chapter One'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 1,
    ]);
    $node2 = Story::create([
        'expedition_id' => $expedition->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'title' => ['en' => 'Chapter Two'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 2,
    ]);

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->call('reorderTree', [
            [
                'nodeId' => $node2->id,
                'newParentId' => null,
                'position' => 'before',
                'referenceId' => $node1->id,
            ],
        ]);

    $order1 = (int) Story::find($node1->id)->sort_order;
    $order2 = (int) Story::find($node2->id)->sort_order;

    expect($order2)->toBeLessThan($order1);
});

it('a book node cannot be created with a parent belonging to another expedition', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $otherExpedition = Expedition::factory()->create();
    $foreignNode = Story::create([
        'expedition_id' => $otherExpedition->id,
        'parent_id' => null,
        'waypoint_id' => null,
        'title' => ['en' => 'Foreign Chapter'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 0,
    ]);

    Livewire::test(BookPage::class, ['record' => $expedition->getRouteKey()])
        ->callAction('create', data: [
            'title' => 'New Chapter',
            'status' => StoryStatus::Draft->value,
            'parent_id' => $foreignNode->id,
        ]);

    // Filament's Select rejects values outside the allowed options, so the foreign
    // parent_id is nullified before saving. No story for this expedition should have
    // the foreign node as parent.
    expect(
        Story::where('expedition_id', $expedition->id)
            ->where('parent_id', $foreignNode->id)
            ->count()
    )->toBe(0);
});

// — Waypoint attach select label —

it('waypoint attach select option label is the english name', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    Waypoint::factory()->create(['name' => ['en' => 'Pura Lempuyang']]);

    $manager = Livewire::test(WaypointsRelationManager::class, [
        'ownerRecord' => $expedition,
        'pageClass' => EditExpedition::class,
    ])->mountTableAction('attach');

    $results = $manager->instance()
        ->callSchemaComponentMethod('mountedActionSchema0.recordId', 'getSearchResultsForJs', ['search' => 'Pura']);

    expect($results)->not->toBeEmpty()
        ->and(collect($results)->pluck('label')->toArray())->toContain('Pura Lempuyang');
});

// — Redirects —

it('creating a waypoint redirects to the waypoint list', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateWaypoint::class)
        ->fillForm([
            'name' => 'Redirect Waypoint',
            'coordinates' => '-8.5069, 115.2625',
        ])
        ->call('create')
        ->assertRedirect(WaypointResource::getUrl('index'));
});

it('editing a waypoint redirects to the waypoint list', function () {
    $this->actingAs(adminUser());

    $waypoint = Waypoint::factory()->create();

    Livewire::test(EditWaypoint::class, ['record' => $waypoint->getRouteKey()])
        ->call('save')
        ->assertRedirect(WaypointResource::getUrl('index'));
});

it('creating an expedition redirects to the expedition edit page', function () {
    $this->actingAs(adminUser());

    Livewire::test(CreateExpedition::class)
        ->fillForm([
            'title' => 'Redirect Test Expedition',
            'tagline' => 'A ride.',
            'summary' => 'Go somewhere.',
            'transport' => Transport::Motorbike->value,
            'days' => 1,
            'distance_km' => 50,
            'difficulty' => Difficulty::Easy->value,
            'start_area' => 'Kuta',
            'status' => ExpeditionStatus::Draft->value,
        ])
        ->call('create')
        ->assertRedirectContains('/admin/expeditions/')
        ->assertRedirectContains('/edit');
});

it('editing an expedition redirects to the expedition list', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();

    Livewire::test(EditExpedition::class, ['record' => $expedition->getRouteKey()])
        ->call('save')
        ->assertRedirect(ExpeditionResource::getUrl('index'));
});

// — Waypoint delete guards —

it('admin cannot delete a waypoint that is attached to an expedition', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create();
    $expedition->waypoints()->attach($waypoint, ['sort_order' => 0]);

    Livewire::test(ListWaypoints::class)
        ->callTableAction('delete', $waypoint);

    expect(Waypoint::withTrashed()->find($waypoint->id))->not->toBeNull()
        ->and(Waypoint::find($waypoint->id))->not->toBeNull(); // not soft-deleted
});

it('admin cannot delete a waypoint that is referenced by a book node', function () {
    $this->actingAs(adminUser());

    $expedition = Expedition::factory()->create();
    $waypoint = Waypoint::factory()->create();
    Story::create([
        'expedition_id' => $expedition->id,
        'waypoint_id' => $waypoint->id,
        'title' => ['en' => 'Test Story'],
        'status' => StoryStatus::Draft->value,
        'sort_order' => 0,
    ]);

    Livewire::test(ListWaypoints::class)
        ->callTableAction('delete', $waypoint);

    expect(Waypoint::find($waypoint->id))->not->toBeNull();
});
