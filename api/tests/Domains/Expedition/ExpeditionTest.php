<?php

declare(strict_types=1);

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\StorybookNode;
use App\Domains\Expedition\Models\Waypoint;
use App\Domains\Story\Models\Story;
use Clickbar\Magellan\Data\Geometries\Point;
use Database\Seeders\DevSeeder;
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

it('DevSeeder is idempotent', function () {
    $this->seed(DevSeeder::class);

    $counts = [
        'expeditions' => Expedition::count(),
        'waypoints' => Waypoint::count(),
        'stories' => Story::count(),
        'nodes' => StorybookNode::count(),
    ];

    $this->seed(DevSeeder::class);

    expect(Expedition::count())->toBe($counts['expeditions'])
        ->and(Waypoint::count())->toBe($counts['waypoints'])
        ->and(Story::count())->toBe($counts['stories'])
        ->and(StorybookNode::count())->toBe($counts['nodes'])
        ->and(StorybookNode::whereNotNull('waypoint_id')->count())->toBeGreaterThanOrEqual(2);
});

it('DevSeeder refuses to run in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => (new DevSeeder)->run())->toThrow(RuntimeException::class);
});
