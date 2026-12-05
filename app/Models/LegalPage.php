<?php

namespace App\Models;

use App\Enums\LegalPageKey;
use Database\Factories\LegalPageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A legal page (CDC 6.1). entity_id null = group text; otherwise an addition shown under the group text on that entity's site.
 *
 * @property int $id
 * @property int|null $entity_id
 * @property LegalPageKey $key
 * @property string|null $seo_description
 */
class LegalPage extends Model
{
    /** @use HasFactory<LegalPageFactory> */
    use HasFactory;

    protected $fillable = ['entity_id', 'key', 'seo_description'];

    protected function casts(): array
    {
        return ['key' => LegalPageKey::class];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<LegalPageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(LegalPageVersion::class)->orderByDesc('number');
    }

    /** The version in force: the latest one whose publication date has come. */
    public function currentVersion(): ?LegalPageVersion
    {
        return $this->versions()->published()->first();
    }

    public function label(): string
    {
        return $this->key->label();
    }

    public function nextVersionNumber(): int
    {
        return (int) $this->versions()->max('number') + 1;
    }

    /** @param  Builder<LegalPage>  $query */
    public function scopeForGroup(Builder $query): void
    {
        $query->whereNull('entity_id');
    }

    /** Address of a legal page, on the entity's site when given (the layout stays the entity's). */
    public static function urlFor(LegalPageKey $key, ?Entity $entity = null): string
    {
        return $entity === null || $entity->is_portal
            ? url($key->slug())
            : url($entity->slug.'/'.$key->slug());
    }

    /**
     * Version numbers in force for the given pages, stored with an acceptance (CDC 6.1).
     *
     * @param  array<int, LegalPageKey>  $keys
     * @return array<string, int|null>
     */
    public static function versionsInForce(array $keys): array
    {
        $versions = [];
        foreach ($keys as $key) {
            $page = self::query()->forGroup()->where('key', $key->value)->first();
            $versions[$key->value] = $page?->currentVersion()?->number;
        }

        return $versions;
    }
}
