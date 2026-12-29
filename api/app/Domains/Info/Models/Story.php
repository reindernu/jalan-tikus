<?php

declare(strict_types=1);

namespace App\Domains\Info\Models;

use App\Domains\Info\Database\Factories\StoryFactory;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Openplain\FilamentTreeView\Concerns\HasTreeStructure;
use Spatie\Translatable\HasTranslations;

#[UseFactory(StoryFactory::class)]
class Story extends BaseModel
{
    /** @use HasFactory<StoryFactory> */
    use HasFactory, HasTranslations, HasTreeStructure, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'body'];

    protected $fillable = [
        'expedition_id',
        'parent_id',
        'waypoint_id',
        'sort_order',
        'title',
        'body',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoryStatus::class,
        ];
    }

    public function getOrderKeyName(): string
    {
        return 'sort_order';
    }
}
