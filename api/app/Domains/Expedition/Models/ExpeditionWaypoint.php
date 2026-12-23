<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Translatable\HasTranslations;

class ExpeditionWaypoint extends Pivot
{
    use HasTranslations;

    public $timestamps = false;

    protected $table = 'expedition_waypoint';

    /** @var list<string> */
    protected array $translatable = ['warning'];

    protected $fillable = [
        'sort_order',
        'day',
        'warning',
        'is_overnight',
    ];

    protected function casts(): array
    {
        return [
            'is_overnight' => 'boolean',
        ];
    }
}
