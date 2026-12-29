<?php

declare(strict_types=1);

namespace App\Domains\Info\Providers;

use App\Domains\Info\Models\Practical;
use App\Domains\Info\Models\Story;
use App\Domains\Info\Models\Voice;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class InfoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Relation::morphMap([
            'story' => Story::class,
            'voice' => Voice::class,
            'practical' => Practical::class,
        ]);
    }
}
