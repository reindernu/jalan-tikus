<?php

declare(strict_types=1);

namespace App\Domains\Shared\Models;

use App\Domains\Shared\Traits\StoresDatesInUtc;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for every main domain model.
 * Source: Bali Compass BaseModel, changed from int id + uuid column to a UUID primary key (decision: UUID keys, no int id).
 */
abstract class BaseModel extends Model
{
    use HasUuids;
    use StoresDatesInUtc;

    /**
     * Frontend URL path of this record, e.g. /services/{slug}. Null for models without a public page.
     * Used by API resources (a `path` field), search results and Filament "View on site".
     */
    public function getPath(): ?string
    {
        return null;
    }
}
