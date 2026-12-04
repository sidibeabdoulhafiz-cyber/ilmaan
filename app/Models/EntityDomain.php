<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Optional own domain or sub-domain for an entity (CDC 2.1). Unused in phase 0.
 *
 * @property int $entity_id
 * @property string $host
 * @property bool $is_primary
 */
class EntityDomain extends Model
{
    protected $fillable = ['entity_id', 'host', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
