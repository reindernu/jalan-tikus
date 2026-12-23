<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Providers;

use App\Domains\Expedition\Models\Expedition;
use App\Domains\Expedition\Models\Waypoint;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class ExpeditionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::morphMap([
            'expedition' => Expedition::class,
            'waypoint' => Waypoint::class,
        ]);
    }
}
