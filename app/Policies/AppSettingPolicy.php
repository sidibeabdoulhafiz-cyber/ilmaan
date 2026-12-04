<?php

namespace App\Policies;

use App\Models\AppSetting;
use App\Models\User;

class AppSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, AppSetting $setting): bool
    {
        return $user->can('settings.view') && $this->inScope($user, $setting);
    }

    public function create(User $user): bool
    {
        return $user->can('settings.create');
    }

    public function update(User $user, AppSetting $setting): bool
    {
        return $user->can('settings.update') && $this->inScope($user, $setting);
    }

    public function delete(User $user, AppSetting $setting): bool
    {
        return $user->can('settings.delete') && $this->inScope($user, $setting);
    }

    // Global settings (no entity) belong to roles covering every entity.
    private function inScope(User $user, AppSetting $setting): bool
    {
        return $setting->entity_id === null
            ? $user->accessibleEntityIds() === null
            : $user->canAccessEntity($setting->entity_id);
    }
}
