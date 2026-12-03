<?php

namespace App\Support\Access;

use App\Models\User;

/**
 * Spatie teams: bare $user->can('perm') fails without a team id.
 * Site-scoped roles must be checked against an authorized site.
 */
final class SitePermission
{
    public static function onAnySite(User $user, string $permission): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isPlatformAdmin()) {
            return ! in_array($permission, User::developerOnlyPermissions(), true);
        }

        foreach ($user->authorizedSiteIds() as $siteId) {
            if ($user->hasSitePermission($permission, (int) $siteId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function anyOnAnySite(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::onAnySite($user, $permission)) {
                return true;
            }
        }

        return false;
    }
}
