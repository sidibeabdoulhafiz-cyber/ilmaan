<?php

namespace App\Models;

use App\Enums\RequestType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $entity_id
 * @property string $name
 * @property string $slug
 * @property RequestType $request_type
 * @property string|null $intro
 * @property string|null $submit_label
 * @property array<int, string>|null $recipients
 * @property int|null $sla_hours
 * @property string|null $confirmation_message
 * @property string|null $autoreply_subject
 * @property string|null $autoreply_body
 * @property bool $is_active
 */
class Form extends Model
{
    protected $fillable = [
        'entity_id', 'name', 'slug', 'request_type', 'intro', 'submit_label', 'recipients', 'sla_hours',
        'confirmation_message', 'autoreply_subject', 'autoreply_body', 'is_active',
    ];

    protected function casts(): array
    {
        return ['request_type' => RequestType::class, 'recipients' => 'array', 'is_active' => 'boolean', 'sla_hours' => 'integer'];
    }

    /** @return BelongsTo<Entity, $this> */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /** @return HasMany<FormField, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('sort_order');
    }

    /** @return HasMany<FormSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function publicUrl(bool $submit = false): string
    {
        $this->loadMissing('entity');

        return $this->entity->is_portal
            ? route($submit ? 'forms.portal.store' : 'forms.portal.show', $this->slug)
            : route($submit ? 'forms.store' : 'forms.show', [$this->entity->slug, $this->slug]);
    }

    /** @param  Builder<Form>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
