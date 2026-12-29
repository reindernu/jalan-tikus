<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\FormRequest;

// Source: VillaOps tests/Arch/ArchTest.php, made generic. Add a line per new domain dependency rule.

arch('Shared depends on no other domain')
    ->expect('App\Domains\Shared')
    ->not->toUse(['App\Domains\Identity', 'App\Domains\Info', 'App\Domains\Expedition']);   // add every other domain here

arch('Info imports only Identity or Shared')
    ->expect('App\Domains\Info')
    ->not->toUse(['App\Domains\Expedition'])   // add future business domains here
    ->ignoring('App\Domains\Info\Database\Seeders');   // seeders may reference sibling domains for fixtures

arch('Expedition imports only Info, Identity or Shared')
    ->expect('App\Domains\Expedition')
    ->not->toUse(['App\Domains\Kit', 'App\Domains\Entry']);   // add future business domains here

arch('Actions never see HTTP (D28)')
    ->expect(['App\Domains\Shared\Actions', 'App\Domains\Identity\Actions', 'App\Domains\Expedition\Actions'])   // add each new domain
    ->not->toUse(['Illuminate\Http', 'Illuminate\Support\Facades\Request', 'Illuminate\Support\Facades\Auth']);

arch('Queries never see HTTP')
    ->expect(['App\Domains\Identity\Queries'])   // add each new domain
    ->not->toUse(['Illuminate\Http', 'Illuminate\Support\Facades\Auth']);

arch('Controllers do not use the DB facade')
    ->expect(['App\Domains\Identity\Http\Controllers'])   // add each new domain
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('No FormRequests anywhere (rules live in DTOs)')
    ->expect('App')
    ->not->toExtend(FormRequest::class);

arch('No laravel-actions (D28)')
    ->expect('App')
    ->not->toUse('Lorisleiva\Actions');

arch('Strict types everywhere')
    ->expect('App')
    ->toUseStrictTypes();
