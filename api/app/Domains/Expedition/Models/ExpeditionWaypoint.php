<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ExpeditionWaypoint extends Pivot
{
    public $timestamps = false;

    protected $table = 'expedition_waypoint';

    protected $fillable = [
        'sort_order',
    ];
}
