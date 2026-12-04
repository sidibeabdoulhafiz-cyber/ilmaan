<?php

namespace App\Models;

use App\Support\EntitySettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Grouped settings, global (entity_id null) or per entity: header, hero, footer, theme, contacts...
 *
 * @property int|null $entity_id
 * @property string $group
 * @property string $key
 * @property mixed $value
 */
class AppSetting extends Model
{
    protected $fillable = ['entity_id', 'group', 'key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        // CDC 6: cache cleared automatically on every change.
        static::saved(fn () => EntitySettings::flush());
        static::deleted(fn () => EntitySettings::flush());
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
