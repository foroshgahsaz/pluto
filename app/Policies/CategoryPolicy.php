<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use App\Support\Access\SitePermission;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return SitePermission::onAnySite($user, 'categories.view');
    }

    public function view(User $user, Category $category): bool
    {
        return SitePermission::onAnySite($user, 'categories.view')
            && $user->belongsToSite($category->site_id);
    }

    public function create(User $user): bool
    {
        return SitePermission::onAnySite($user, 'categories.create');
    }

    public function update(User $user, Category $category): bool
    {
        return SitePermission::onAnySite($user, 'categories.update')
            && $user->belongsToSite($category->site_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return SitePermission::onAnySite($user, 'categories.delete')
            && $user->belongsToSite($category->site_id);
    }
}
