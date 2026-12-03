<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;
use App\Support\Access\SitePermission;

class SitePolicy
{
    public function viewAny(User $user): bool
    {
        return SitePermission::onAnySite($user, 'sites.view');
    }

    public function view(User $user, Site $site): bool
    {
        return $user->belongsToSite($site->id)
            && (
                $user->isGlobalOperator()
                || $user->hasSitePermission('sites.view', $site->id)
            );
    }

    public function create(User $user): bool
    {
        return $user->isGlobalOperator()
            || SitePermission::onAnySite($user, 'sites.create');
    }

    public function update(User $user, Site $site): bool
    {
        if ($user->isGlobalOperator()) {
            return true;
        }

        return $user->belongsToSite($site->id)
            && $user->hasSitePermission('sites.update', $site->id);
    }

    public function delete(User $user, Site $site): bool
    {
        if ($user->isGlobalOperator()) {
            return true;
        }

        return $user->belongsToSite($site->id)
            && $user->hasSitePermission('sites.delete', $site->id);
    }
}
