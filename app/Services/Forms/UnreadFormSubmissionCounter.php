<?php

namespace App\Services\Forms;

use App\Models\FormSubmission;
use App\Models\User;

class UnreadFormSubmissionCounter
{
    public function forUser(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        $siteIds = collect($user->authorizedSiteIds())
            ->filter(fn ($siteId) => $user->hasSitePermission('form_submissions.view', (int) $siteId))
            ->values()
            ->all();

        if ($siteIds === []) {
            return 0;
        }

        return FormSubmission::query()
            ->whereNull('seen_at')
            ->whereIn('site_id', $siteIds)
            ->count();
    }

    public function markFormSeen(int $formId): void
    {
        FormSubmission::query()
            ->where('form_id', $formId)
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);
    }
}
