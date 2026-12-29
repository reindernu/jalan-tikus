<?php

declare(strict_types=1);

namespace App\Domains\Info\Models;

use App\Domains\Info\Database\Factories\PracticalFactory;
use App\Domains\Info\Enums\StoryStatus;
use App\Domains\Info\Events\PracticalSwitchedOn;
use App\Domains\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * @property bool $add_to_every_expedition
 */
#[UseFactory(PracticalFactory::class)]
class Practical extends BaseModel
{
    /** @use HasFactory<PracticalFactory> */
    use HasFactory, HasTranslations, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'body'];

    protected $fillable = [
        'title',
        'body',
        'add_to_every_expedition',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'add_to_every_expedition' => 'boolean',
            'status' => StoryStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Practical $practical): void {
            if ($practical->add_to_every_expedition) {
                event(new PracticalSwitchedOn($practical));
            }
        });

        static::updated(function (Practical $practical): void {
            if ($practical->wasChanged('add_to_every_expedition') && $practical->add_to_every_expedition) {
                event(new PracticalSwitchedOn($practical));
            }
        });
    }
}
