<?php

namespace App\Policies;

use App\Models\EmailCampaign;
use App\Models\User;

/** CDC 13.1: emailing is reserved to the "campaigns" rights (administrator by default). */
class EmailCampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, EmailCampaign $record): bool
    {
        return $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return $user->can('campaigns.create');
    }

    public function update(User $user, EmailCampaign $record): bool
    {
        return $user->can('campaigns.update');
    }

    public function delete(User $user, EmailCampaign $record): bool
    {
        return $user->can('campaigns.delete');
    }
}
