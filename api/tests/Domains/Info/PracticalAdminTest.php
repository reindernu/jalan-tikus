<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Practical;
use App\Filament\Resources\PracticalResource\Pages\CreatePractical;
use App\Filament\Resources\PracticalResource\Pages\EditPractical;
use Livewire\Livewire;

function practicalAdminUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

// Requirement 14: switch on → append to all expeditions; switch off→on → append to those lacking it;
// new expedition → gets all switched-on practicals.

it('creating a practical with add_to_every_expedition=true appends it to all expeditions', function () {
    $this->actingAs(practicalAdminUser());

    $exp1 = Expedition::factory()->create();
    $exp2 = Expedition::factory()->create();

    Livewire::test(CreatePractical::class)
        ->fillForm([
            'title' => 'Getting Around',
            'status' => StoryStatus::Draft->value,
            'add_to_every_expedition' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $practical = Practical::first();
    expect($practical)->not->toBeNull();

    expect($exp1->practicals()->where('practicals.id', $practical->id)->exists())->toBeTrue();
    expect($exp2->practicals()->where('practicals.id', $practical->id)->exists())->toBeTrue();
});

it('creating a practical with add_to_every_expedition=false does not append to expeditions', function () {
    $this->actingAs(practicalAdminUser());

    $exp = Expedition::factory()->create();

    Livewire::test(CreatePractical::class)
        ->fillForm([
            'title' => 'Optional Practical',
            'status' => StoryStatus::Draft->value,
            'add_to_every_expedition' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $practical = Practical::first();
    expect($exp->practicals()->where('practicals.id', $practical->id)->exists())->toBeFalse();
});

it('switching add_to_every_expedition from off to on appends to expeditions that lack it', function () {
    $this->actingAs(practicalAdminUser());

    $practical = Practical::factory()->create([
        'add_to_every_expedition' => false,
        'status' => StoryStatus::Draft,
    ]);

    $expWithout = Expedition::factory()->create();
    $expWith = Expedition::factory()->create();

    // Manually attach the practical to expWith only.
    $expWith->practicals()->attach($practical->id, ['sort_order' => 0]);

    Livewire::test(EditPractical::class, ['record' => $practical->getRouteKey()])
        ->fillForm(['add_to_every_expedition' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    // expWithout must now have the practical.
    expect($expWithout->practicals()->where('practicals.id', $practical->id)->exists())->toBeTrue();

    // expWith still has it (no duplicate).
    expect($expWith->practicals()->where('practicals.id', $practical->id)->count())->toBe(1);
});

it('a new expedition automatically gets all switched-on practicals', function () {
    $this->actingAs(practicalAdminUser());

    $switchedOn = Practical::factory()->switchedOn()->create(['status' => StoryStatus::Draft]);
    $switchedOff = Practical::factory()->create(['status' => StoryStatus::Draft]);

    $expedition = Expedition::factory()->create();

    expect($expedition->practicals()->where('practicals.id', $switchedOn->id)->exists())->toBeTrue();
    expect($expedition->practicals()->where('practicals.id', $switchedOff->id)->exists())->toBeFalse();
});
