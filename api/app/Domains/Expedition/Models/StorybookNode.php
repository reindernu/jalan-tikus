<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Models;

use App\Domains\Expedition\Database\Factories\StorybookNodeFactory;
use App\Domains\Shared\Models\BaseModel;
use App\Domains\Story\Models\Story;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(StorybookNodeFactory::class)]
class StorybookNode extends BaseModel
{
    /** @use HasFactory<StorybookNodeFactory> */
    use HasFactory;

    protected $fillable = [
        'expedition_id',
        'story_id',
        'parent_id',
        'waypoint_id',
        'sort_order',
    ];

    /** @return BelongsTo<Expedition, $this> */
    public function expedition(): BelongsTo
    {
        return $this->belongsTo(Expedition::class);
    }

    /** @return BelongsTo<Story, $this> */
    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    /** @return BelongsTo<StorybookNode, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(StorybookNode::class, 'parent_id');
    }

    /** @return BelongsTo<Waypoint, $this> */
    public function waypoint(): BelongsTo
    {
        return $this->belongsTo(Waypoint::class);
    }

    /** @return HasMany<StorybookNode, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(StorybookNode::class, 'parent_id');
    }
}
