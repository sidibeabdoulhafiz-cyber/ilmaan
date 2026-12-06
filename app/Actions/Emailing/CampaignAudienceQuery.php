<?php

namespace App\Actions\Emailing;

use App\Enums\CampaignAudience;
use App\Enums\InvoiceStatus;
use App\Enums\PartnerStatus;
use App\Models\EmailCampaign;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * CDC 13.1: the contacts a campaign reaches. Only clients who accepted messages and confirmed their address;
 * never team accounts. Interest in an entity: a purchase there, or the topic chosen in their preferences.
 */
class CampaignAudienceQuery
{
    /**
     * @param  array<int, int>|null  $entityIds
     * @param  array<int, int>|null  $userIds
     * @return Builder<User>
     */
    public function __invoke(CampaignAudience $audience, ?array $entityIds = null, ?array $userIds = null): Builder
    {
        $paid = fn (QueryBuilder $q) => $q->selectRaw('1')->from('invoices')->whereColumn('invoices.user_id', 'users.id')
            ->where('invoices.status', InvoiceStatus::Paid->value);

        $query = User::query()
            ->where('email_consent', true)
            ->whereNotNull('email_verified_at')
            ->whereDoesntHave('roles', fn (Builder $q) => $q->where('is_team', true));

        match ($audience) {
            CampaignAudience::All => null,
            CampaignAudience::Clients => $query->whereExists($paid),
            CampaignAudience::Prospects => $query->whereNotExists($paid),
            CampaignAudience::Partners => $query->whereHas('partnerProfile', fn (Builder $q) => $q->where('status', PartnerStatus::Active->value)),
            CampaignAudience::Manual => $query->whereIn('id', $userIds ?? []),
        };

        $entityIds = array_values(array_filter($entityIds ?? []));
        if ($entityIds !== []) {
            $slugs = Entity::query()->whereIn('id', $entityIds)->pluck('slug')->all();
            $query->where(function (Builder $q) use ($entityIds, $slugs): void {
                $q->whereExists(fn (QueryBuilder $sub) => $sub->selectRaw('1')->from('invoices')->whereColumn('invoices.user_id', 'users.id')
                    ->where('invoices.status', InvoiceStatus::Paid->value)->whereIn('invoices.entity_id', $entityIds));
                foreach ($slugs as $slug) {
                    $q->orWhereJsonContains('topics', $slug);
                }
            });
        }

        return $query;
    }

    /** @return Builder<User> */
    public function forCampaign(EmailCampaign $campaign): Builder
    {
        return $this($campaign->audience, $campaign->entity_ids, $campaign->user_ids);
    }
}
