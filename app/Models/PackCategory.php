<?php

namespace App\Models;

use Database\Factories\PackCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A family of packs (branding, tournament graphics…) with the brief questionnaires that fit it.
 *
 * @property int $id
 * @property int $entity_id
 * @property string $name
 * @property string $slug
 * @property string|null $tagline
 * @property int $sort_order
 */
class PackCategory extends Model
{
    /** @use HasFactory<PackCategoryFactory> */
    use HasFactory;

    protected $fillable = ['entity_id', 'name', 'slug', 'tagline', 'sort_order'];

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<Pack, $this> */
    public function packs(): HasMany
    {
        return $this->hasMany(Pack::class)->orderBy('sort_order');
    }

    /** @return BelongsToMany<BriefTemplate, $this> */
    public function briefTemplates(): BelongsToMany
    {
        return $this->belongsToMany(BriefTemplate::class);
    }
}
