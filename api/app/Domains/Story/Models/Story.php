<?php

declare(strict_types=1);

namespace App\Domains\Story\Models;

use App\Domains\Shared\Models\BaseModel;
use App\Domains\Story\Database\Factories\StoryFactory;
use App\Domains\Story\Enums\StoryStatus;
use App\Domains\Story\Enums\StoryType;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

#[UseFactory(StoryFactory::class)]
class Story extends BaseModel
{
    /** @use HasFactory<StoryFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'body', 'excerpt', 'contributor_description'];

    protected $fillable = [
        'type',
        'title',
        'body',
        'excerpt',
        'contributor_name',
        'contributor_description',
        'spoken_language',
        'consent_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'type' => StoryType::class,
            'status' => StoryStatus::class,
            'consent_at' => 'datetime',
        ];
    }
}
