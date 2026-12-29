<?php

declare(strict_types=1);

namespace App\Domains\Info\Models;

use App\Domains\Info\Database\Factories\VoiceFactory;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Shared\Models\BaseModel;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * @property Point|null $location
 */
#[UseFactory(VoiceFactory::class)]
class Voice extends BaseModel
{
    /** @use HasFactory<VoiceFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'body', 'contributor_description'];

    protected $hidden = ['location'];

    protected $fillable = [
        'waypoint_id',
        'location',
        'radius_m',
        'title',
        'body',
        'contributor_name',
        'contributor_description',
        'spoken_language',
        'consent_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'location' => Point::class,
            'status' => StoryStatus::class,
            'consent_at' => 'datetime',
        ];
    }
}
