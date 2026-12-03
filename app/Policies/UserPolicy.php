<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Access\SitePermission;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return SitePermission::onAnySite($user, 'users.view');
    }

    public function view(User $actor, User $model): bool
    {
        return SitePermission::onAnySite($actor, 'users.view');
    }

    public function create(User $user): bool
    {
        return SitePermission::onAnySite($user, 'users.create');
    }

    public function update(User $actor, User $model): bool
    {
        // Only the developer may edit developer accounts.
        if ($model->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return SitePermission::onAnySite($actor, 'users.update');
    }

    public function delete(User $actor, User $model): bool
    {
        if ($actor->id === $model->id) {
            return false;
        }

        if ($model->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return false;
        }

        return SitePermission::onAnySite($actor, 'users.delete');
    }

    public function assignRoles(User $actor): bool
    {
        return SitePermission::onAnySite($actor, 'users.assign_roles');
    }

    public function assignSuperAdmin(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function assignPlatformAdmin(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function promoteToSuperAdmin(User $actor, User $model): bool
    {
        return $actor->isSuperAdmin() && $actor->id !== $model->id;
    }
}
