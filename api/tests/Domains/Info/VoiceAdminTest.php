<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Voice;
use App\Filament\Resources\VoiceResource\Pages\CreateVoice;
use App\Filament\Resources\VoiceResource\Pages\EditVoice;
use App\Filament\Resources\WaypointResource\Pages\ListWaypoints;
use Clickbar\Magellan\Data\Geometries\Point;
use Livewire\Livewire;

function voiceAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

// Requirement 11: consent validation, waypoint or point required

it('voice form accepts a draft without consent_at', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Draft Voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $waypoint->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Voice::count())->toBe(1);
});

it('voice form rejects published status without consent_at', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Published Voice',
            'status' => StoryStatus::Published->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $waypoint->id,
            'consent_at' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['consent_at']);
});

it('voice form accepts published status with consent_at', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Published Voice',
            'status' => StoryStatus::Published->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $waypoint->id,
            'consent_at' => now()->toIso8601String(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Voice::count())->toBe(1);
});

it('voice form accepts coordinates when no waypoint is provided', function () {
    $this->actingAs(voiceAdminUser());

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Coordinate Voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'area',
            'coordinates' => '-8.6520, 115.2191',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();
    expect($voice->location)->not->toBeNull();
});

it('voice form rejects when location_type is not chosen', function () {
    $this->actingAs(voiceAdminUser());

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Incomplete Voice',
            'status' => StoryStatus::Draft->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['location_type']);
});

it('voice form defaults radius_m to 1500 when coordinates are set without explicit radius', function () {
    $this->actingAs(voiceAdminUser());

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Coordinate Voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'area',
            'coordinates' => '-8.6520, 115.2191',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();
    expect($voice->radius_m)->toBe(1500);
});

it('creating a waypoint voice stores null location and null radius_m', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Waypoint Voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $waypoint->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();
    expect($voice->waypoint_id)->toBe((string) $waypoint->id);
    expect($voice->location)->toBeNull();
    expect($voice->radius_m)->toBeNull();
});

it('creating an area voice stores null waypoint_id', function () {
    $this->actingAs(voiceAdminUser());

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Area Voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'area',
            'coordinates' => '-8.6520, 115.2191',
            'radius_m' => 2000,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();
    expect($voice->waypoint_id)->toBeNull();
    expect($voice->location)->not->toBeNull();
    expect($voice->radius_m)->toBe(2000);
});

it('a waypoint with a linked voice cannot be deleted', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    Voice::factory()->create([
        'waypoint_id' => $waypoint->id,
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(ListWaypoints::class)
        ->callTableAction('delete', $waypoint);

    expect(Waypoint::find($waypoint->id))->not->toBeNull();
});

// Requirement: reopening a saved voice on a point must not throw a Livewire serialization error

it('editing a voice on a waypoint renders without error and shows no coordinates', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    $voice = Voice::factory()->create([
        'waypoint_id' => $waypoint->id,
        'status' => StoryStatus::Draft,
        'location' => null,
        'radius_m' => null,
    ]);

    $component = Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->assertSuccessful();

    expect($component->get('data.waypoint_id'))->toBe((string) $waypoint->id);
    expect($component->get('data.coordinates'))->toBeNull();
});

it('editing a voice on a point renders without error and preserves coordinates and radius', function () {
    $this->actingAs(voiceAdminUser());

    $voice = Voice::factory()->create([
        'location' => Point::makeGeodetic(-8.6520, 115.2191),
        'radius_m' => 500,
        'status' => StoryStatus::Draft,
    ]);

    $component = Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->assertSuccessful();

    expect($component->get('data.coordinates'))->toContain('-8.652');
    expect($component->get('data.coordinates'))->toContain('115.2191');
    expect($component->get('data.radius_m'))->toBe(500);
});

it('saving a voice on a point and reopening it preserves both coordinates and radius', function () {
    $this->actingAs(voiceAdminUser());

    $voice = Voice::factory()->create([
        'location' => Point::makeGeodetic(-8.6520, 115.2191),
        'radius_m' => 750,
        'status' => StoryStatus::Draft,
    ]);

    // Save without changing anything, then reload
    Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    $component = Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->assertSuccessful();

    expect($component->get('data.coordinates'))->toContain('-8.652');
    expect((int) $component->get('data.radius_m'))->toBe(750);
});

it('switching a waypoint voice to area on edit clears waypoint_id and sets location', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    $voice = Voice::factory()->create([
        'waypoint_id' => $waypoint->id,
        'location' => null,
        'radius_m' => null,
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->fillForm([
            'location_type' => 'area',
            'coordinates' => '-8.6520, 115.2191',
            'radius_m' => 1000,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $voice->refresh();
    expect($voice->waypoint_id)->toBeNull();
    expect($voice->location)->not->toBeNull();
    expect($voice->radius_m)->toBe(1000);
});

it('switching an area voice to waypoint on edit clears location and radius_m', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    $voice = Voice::factory()->create([
        'waypoint_id' => null,
        'location' => Point::makeGeodetic(-8.6520, 115.2191),
        'radius_m' => 500,
        'status' => StoryStatus::Draft,
    ]);

    Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->fillForm([
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $waypoint->id,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $voice->refresh();
    expect($voice->waypoint_id)->toBe((string) $waypoint->id);
    expect($voice->location)->toBeNull();
    expect($voice->radius_m)->toBeNull();
});

it('editing a voice updates the consent_at requirement', function () {
    $this->actingAs(voiceAdminUser());

    $waypoint = Waypoint::factory()->create(['name' => ['en' => 'Test Waypoint']]);
    $voice = Voice::factory()->create([
        'waypoint_id' => $waypoint->id,
        'status' => StoryStatus::Draft,
        'consent_at' => null,
    ]);

    // Switching to published without consent_at must fail.
    Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->fillForm(['status' => StoryStatus::Published->value])
        ->call('save')
        ->assertHasFormErrors(['consent_at']);
});
