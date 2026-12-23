<?php

declare(strict_types=1);

namespace App\Domains\Story\Providers;

use App\Domains\Story\Models\Story;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class StoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::morphMap([
            'story' => Story::class,
        ]);
    }
}
