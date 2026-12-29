<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Models;

use App\Domains\Expedition\Database\Factories\ExpeditionFactory;
use App\Domains\Expedition\Enums\Difficulty;
use App\Domains\Expedition\Enums\ExpeditionStatus;
use App\Domains\Expedition\Enums\Transport;
use App\Domains\Info\Models\Practical;
use App\Domains\Info\Models\Story;
use App\Domains\Shared\Models\BaseModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * @property string $slug
 * @property Carbon|null $published_at
 */
#[UseFactory(ExpeditionFactory::class)]
class Expedition extends BaseModel
{
    /** @use HasFactory<ExpeditionFactory> */
    use HasFactory, HasSlug, HasTranslations, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'tagline', 'summary', 'best_season', 'start_area'];

    protected $hidden = ['bounds'];

    protected $fillable = [
        'slug',
        'title',
        'tagline',
        'summary',
        'transport',
        'days',
        'distance_km',
        'difficulty',
        'best_season',
        'start_area',
        'bounds',
        'tiles_path',
        'min_zoom',
        'max_zoom',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'transport' => Transport::class,
            'difficulty' => Difficulty::class,
            'status' => ExpeditionStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn () => $this->getTranslation('title', 'en'))
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /** @return BelongsToMany<Waypoint, $this, ExpeditionWaypoint, 'pivot'> */
    public function waypoints(): BelongsToMany
    {
        return $this->belongsToMany(Waypoint::class)
            ->using(ExpeditionWaypoint::class)
            ->withPivot(['sort_order'])
            ->orderByPivot('sort_order');
    }

    /** @return HasMany<Story, $this> */
    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    /** @return BelongsToMany<Practical, $this, ExpeditionPractical, 'pivot'> */
    public function practicals(): BelongsToMany
    {
        return $this->belongsToMany(Practical::class)
            ->using(ExpeditionPractical::class)
            ->orderBy('expedition_practical.sort_order');
    }
}
