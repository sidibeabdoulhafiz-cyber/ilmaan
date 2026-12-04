<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Database role with an entity scope (CDC 3.1).
 *
 * @property int $id
 * @property string $name
 * @property string|null $label
 * @property bool $is_team
 * @property bool $all_entities
 */
class Role extends SpatieRole
{
    public const ADMIN = 'admin';

    public const CLIENT = 'client';

    protected function casts(): array
    {
        return [
            'is_team' => 'boolean',
            'all_entities' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Entity, $this> */
    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'role_entities');
    }

    public function isProtected(): bool
    {
        return $this->name === self::ADMIN;
    }
}
