<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Relations\Relation;

it('factory creates a waypoint', function () {
    $waypoint = Waypoint::factory()->create();

    expect($waypoint->id)->not->toBeNull()
        ->and($waypoint->slug)->not->toBeNull()
        ->and($waypoint->location)->toBeInstanceOf(Point::class);
});

it('waypoint location survives a save and reload', function () {
    $waypoint = Waypoint::factory()->create([
        'location' => Point::makeGeodetic(-8.6, 115.3),
    ]);

    $waypoint->refresh();

    expect($waypoint->location)->toBeInstanceOf(Point::class)
        ->and(round($waypoint->location->getLatitude(), 1))->toBe(-8.6)
        ->and(round($waypoint->location->getLongitude(), 1))->toBe(115.3);
});

it('factory creates an expedition', function () {
    $expedition = Expedition::factory()->create();

    expect($expedition->id)->not->toBeNull()
        ->and($expedition->slug)->not->toBeNull();
});

it('factory creates a storybook node', function () {
    $node = StorybookNode::factory()->create();

    expect($node->id)->not->toBeNull();
});

it('morph aliases resolve for expedition and waypoint', function () {
    expect(Relation::getMorphedModel('expedition'))->toBe(Expedition::class)
        ->and(Relation::getMorphedModel('waypoint'))->toBe(Waypoint::class);
});
