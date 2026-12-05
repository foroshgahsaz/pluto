<?php

namespace App\Services\Syndication;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleSyndicationLog;
use App\Models\Site;
use App\Models\SiteSyndicationChannel;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SyndicateArticleToChannels
{
    public function __construct(
        protected MessengerClient $client,
        protected ResolveSyndicationImage $images,
    ) {}

    public function handle(Article $article): void
    {
        if ($article->status !== ArticleStatus::Published) {
            return;
        }

        if (
            ! Schema::hasTable('article_syndication_channels')
            || ! Schema::hasTable('site_syndication_channels')
        ) {
            return;
        }

        $article->loadMissing('site');
        /** @var Site $site */
        $site = $article->site;

        $selectedIds = $article->selectedSyndicationChannelIds();

        if ($selectedIds === []) {
            return;
        }

        $channels = SiteSyndicationChannel::query()
            ->withoutGlobalScopes()
            ->where('site_id', $site->id)
            ->where('is_enabled', true)
            ->whereIn('id', $selectedIds)
            ->whereNotNull('bot_token')
            ->whereNotNull('chat_id')
            ->get();

        if ($channels->isEmpty()) {
            return;
        }

        $url = route('public.article', [$site, $article->slug]);
        $text = trim(implode("\n\n", array_filter([
            '🔔 '.$article->title,
            $article->summary,
            $url,
        ])));

        $image = $this->images->forArticle($article);

        foreach ($channels as $channel) {
            if ($this->alreadySent($article->id, $channel->id)) {
                continue;
            }

            try {
                $result = $this->client->sendArticle(
                    $channel->platform,
                    (string) $channel->bot_token,
                    (string) $channel->chat_id,
                    $text,
                    photoUrl: $image['url'],
                    photoPath: $image['path'],
                );

                ArticleSyndicationLog::query()->create([
                    'article_id' => $article->id,
                    'site_syndication_channel_id' => $channel->id,
                    'status' => 'sent',
                    'response_excerpt' => $result['excerpt'],
                    'sent_at' => now(),
                ]);
            } catch (Throwable $e) {
                ArticleSyndicationLog::query()->create([
                    'article_id' => $article->id,
                    'site_syndication_channel_id' => $channel->id,
                    'status' => 'failed',
                    'response_excerpt' => mb_substr($e->getMessage(), 0, 500),
                    'sent_at' => now(),
                ]);
            }
        }
    }

    protected function alreadySent(int $articleId, int $channelId): bool
    {
        return ArticleSyndicationLog::query()
            ->where('article_id', $articleId)
            ->where('site_syndication_channel_id', $channelId)
            ->where('status', 'sent')
            ->exists();
    }
}