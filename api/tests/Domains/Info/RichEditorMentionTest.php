<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Identity\Enums\Role;
use App\Domains\Identity\Models\User;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Models\Voice;
use App\Filament\Resources\VoiceResource\Pages\CreateVoice;
use App\Filament\Resources\VoiceResource\Pages\EditVoice;
use Livewire\Livewire;

// Prove RichEditor on a translatable field saves and reloads a waypoint
// @mention with only the id as the durable reference.

function mentionUser(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

it('richEditor saves a waypoint mention and the id survives the round-trip', function () {
    $this->actingAs(mentionUser());

    $anchor = Waypoint::factory()->create(['name' => ['en' => 'Sidemen Valley']]);

    $mentionHtml = '<p><span data-type="mention" data-id="'
        .$anchor->id
        .'" data-label="Sidemen Valley" data-char="@">@Sidemen Valley</span></p>';

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Mention test voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $anchor->id,
            'body' => $mentionHtml,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();
    $body = $voice->getTranslation('body', 'en');

    expect($body)->toContain((string) $anchor->id);
});

it('richEditor reloads the mention label from the database, not the stored text', function () {
    $this->actingAs(mentionUser());

    $anchor = Waypoint::factory()->create(['name' => ['en' => 'Old Waypoint Name']]);

    $mentionHtml = '<p><span data-type="mention" data-id="'
        .$anchor->id
        .'" data-label="Old Waypoint Name" data-char="@">@Old Waypoint Name</span></p>';

    Livewire::test(CreateVoice::class)
        ->fillForm([
            'title' => 'Reload test voice',
            'status' => StoryStatus::Draft->value,
            'location_type' => 'waypoint',
            'waypoint_id' => (string) $anchor->id,
            'body' => $mentionHtml,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $voice = Voice::first();

    // Rename the waypoint — the stored label is now stale.
    $anchor->setTranslation('name', 'en', 'New Waypoint Name')->save();

    // Re-save via EditVoice — hydrateMentionLabels() must refresh the label.
    Livewire::test(EditVoice::class, ['record' => $voice->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    $voice->refresh();
    $body = $voice->getTranslation('body', 'en');

    expect($body)->toContain((string) $anchor->id);
    expect($body)->toContain('New Waypoint Name');
    expect($body)->not->toContain('Old Waypoint Name');
});
