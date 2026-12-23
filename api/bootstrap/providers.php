<?php

declare(strict_types=1);

use App\Domains\Expedition\Providers\ExpeditionServiceProvider;
use App\Domains\Identity\Providers\IdentityServiceProvider;
use App\Domains\Shared\Providers\SharedServiceProvider;
use App\Domains\Story\Providers\StoryServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    SharedServiceProvider::class,
    IdentityServiceProvider::class,
    StoryServiceProvider::class,
    ExpeditionServiceProvider::class,
];
