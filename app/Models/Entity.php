<?php

namespace App\Models;

use App\Enums\EntityStatus;
use Database\Factories\EntityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property EntityStatus $status
 * @property bool $is_portal
 * @property int $sort_order
 */
class Entity extends Model
{
    /** @use HasFactory<EntityFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'status', 'is_portal', 'sort_order'];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_portal' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<EntityDomain, $this> */
    public function domains(): HasMany
    {
        return $this->hasMany(EntityDomain::class);
    }

    /** @return HasMany<AppSetting, $this> */
    public function settings(): HasMany
    {
        return $this->hasMany(AppSetting::class);
    }

    /** @return HasMany<WaitlistSignup, $this> */
    public function waitlistSignups(): HasMany
    {
        return $this->hasMany(WaitlistSignup::class);
    }

    /**
     * Entities visible on the public site (header switcher, footer row).
     *
     * @param  Builder<Entity>  $query
     */
    public function scopePubliclyListed(Builder $query): void
    {
        $query->where('status', '!=', EntityStatus::Hidden->value)->orderBy('sort_order');
    }

    /**
     * Restrict to the entities a staff member may manage (CDC 3.1).
     *
     * @param  Builder<Entity>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $ids = $user->accessibleEntityIds();

        if ($ids !== null) {
            $query->whereIn($query->qualifyColumn('id'), $ids);
        }
    }

    public function publicPath(): string
    {
        return $this->is_portal ? '/' : '/'.$this->slug;
    }
}
