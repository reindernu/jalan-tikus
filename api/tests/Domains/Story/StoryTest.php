<?php

declare(strict_types=1);

use App\Domains\Story\Enums\StoryType;
use App\Domains\Story\Models\Story;
use Illuminate\Database\Eloquent\Relations\Relation;

it('factory creates a story', function () {
    $story = Story::factory()->create();

    expect($story->id)->not->toBeNull()
        ->and($story->type)->toBeInstanceOf(StoryType::class)
        ->and($story->title)->not->toBeNull();
});

it('morph alias resolves for story', function () {
    expect(Relation::getMorphedModel('story'))->toBe(Story::class);
});
