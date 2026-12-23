<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Models;

use App\Domains\Expedition\Database\Factories\WaypointFactory;
use App\Domains\Shared\Models\BaseModel;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

#[UseFactory(WaypointFactory::class)]
class Waypoint extends BaseModel
{
    /** @use HasFactory<WaypointFactory> */
    use HasFactory, HasSlug, HasTranslations, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['name'];

    protected $fillable = [
        'slug',
        'name',
        'location',
        'google_maps_url',
    ];

    protected function casts(): array
    {
        return [
            'location' => Point::class,
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn () => $this->getTranslation('name', 'en'))
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }
}
