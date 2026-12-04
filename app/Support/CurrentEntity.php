<?php

namespace App\Support;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Models\EntityDomain;
use Illuminate\Http\Request;

/**
 * Resolves which entity a public request belongs to: own domain first (entity_domains, later), then path.
 */
class CurrentEntity
{
    public function portal(): Entity
    {
        return Entity::query()->where('is_portal', true)->firstOrFail();
    }

    public function fromRequest(Request $request, ?string $slug = null): Entity
    {
        $domain = EntityDomain::query()->where('host', $request->getHost())->with('entity')->first();

        if ($domain !== null && $slug === null) {
            return $domain->entity;
        }

        if ($slug === null) {
            return $this->portal();
        }

        return Entity::query()
            ->where('slug', $slug)
            ->where('is_portal', false)
            ->where('status', '!=', EntityStatus::Hidden->value)
            ->firstOrFail();
    }
}
