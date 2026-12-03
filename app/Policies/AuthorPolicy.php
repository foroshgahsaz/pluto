<?php

namespace App\Policies;

use App\Models\Author;
use App\Models\User;
use App\Support\Access\SitePermission;

class AuthorPolicy
{
    public function viewAny(User $user): bool
    {
        return SitePermission::onAnySite($user, 'articles.view');
    }

    public function view(User $user, Author $author): bool
    {
        return $this->viewAny($user) && $user->belongsToSite($author->site_id);
    }

    public function create(User $user): bool
    {
        return SitePermission::onAnySite($user, 'articles.create');
    }

    public function update(User $user, Author $author): bool
    {
        return SitePermission::onAnySite($user, 'articles.update')
            && $user->belongsToSite($author->site_id);
    }

    public function delete(User $user, Author $author): bool
    {
        return SitePermission::onAnySite($user, 'articles.delete')
            && $user->belongsToSite($author->site_id);
    }
}
