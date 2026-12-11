<?php

declare(strict_types=1);

namespace App\Domains\Identity\Models;

use App\Domains\Identity\Database\Factories\UserFactory;
use App\Domains\Identity\Enums\Role;
use App\Domains\Shared\Traits\StoresDatesInUtc;
use Carbon\Carbon;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * Source: VillaOps Identity User + Jalan Tikus Filament access.
 *
 * @property string $id
 * @property string $first_name
 * @property string|null $last_name
 * @property string|null $display_name
 * @property string $email
 * @property string|null $phone
 * @property string|null $country_code
 * @property string $locale
 * @property bool $active
 * @property string|null $google_id
 * @property string|null $facebook_id
 * @property Carbon|null $last_login_at
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable, SoftDeletes, StoresDatesInUtc;

    protected $fillable = [
        'first_name',
        'last_name',
        'display_name',
        'email',
        'password',
        'phone',
        'country_code',
        'locale',
        'active',
        'google_id',
        'facebook_id',
        'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** Source: Bali Compass User::isAdmin(). */
    public function isAdmin(): bool
    {
        return $this->hasRole([Role::SuperAdmin->value, Role::Admin->value]);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    public function getFilamentName(): string
    {
        return trim("{$this->first_name} {$this->last_name}") ?: $this->email;
    }
}
