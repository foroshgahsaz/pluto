<?php

namespace App\Jobs;

use App\Models\Article;
use App\Services\Syndication\SyndicateArticleToChannels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyndicatePublishedArticleJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $articleId,
    ) {}

    public function handle(SyndicateArticleToChannels $syndicate): void
    {
        $article = Article::query()->withoutGlobalScopes()->find($this->articleId);
        if ($article) {
            $syndicate->handle($article);
        }
    }
}