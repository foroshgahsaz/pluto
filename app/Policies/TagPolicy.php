<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;
use App\Support\Access\SitePermission;

class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return SitePermission::anyOnAnySite($user, ['categories.view', 'articles.view']);
    }

    public function view(User $user, Tag $tag): bool
    {
        return $this->viewAny($user) && $user->belongsToSite($tag->site_id);
    }

    public function create(User $user): bool
    {
        return SitePermission::onAnySite($user, 'articles.create');
    }

    public function update(User $user, Tag $tag): bool
    {
        return SitePermission::onAnySite($user, 'articles.update')
            && $user->belongsToSite($tag->site_id);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return SitePermission::onAnySite($user, 'articles.delete')
            && $user->belongsToSite($tag->site_id);
    }
}
