<?php

namespace App\Services\Editorial;

use App\Models\Article;
use App\Models\SiteSyndicationChannel;

class SyncArticleSyndicationChannels
{
    /**
     * @param  list<int|string>|null  $channelIds
     */
    public function handle(Article $article, ?array $channelIds): void
    {
        $ids = collect($channelIds ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $allowed = SiteSyndicationChannel::query()
            ->withoutGlobalScopes()
            ->where('site_id', $article->site_id)
            ->where('is_enabled', true)
            ->when($ids->isNotEmpty(), fn ($query) => $query->whereIn('id', $ids->all()))
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $syncIds = $ids->intersect($allowed)->values()->all();

        $article->syndicationChannels()->sync($syncIds);
    }
}
