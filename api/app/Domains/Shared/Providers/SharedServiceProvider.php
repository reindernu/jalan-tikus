<?php

declare(strict_types=1);

namespace App\Domains\Shared\Providers;

use App\Domains\Shared\Http\Middleware\ForceJson;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/** Source: VillaOps SharedServiceProvider. */
class SharedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::requireMorphMap();

        $this->app->make(Router::class)
            ->pushMiddlewareToGroup('api', ForceJson::class);
    }
}
