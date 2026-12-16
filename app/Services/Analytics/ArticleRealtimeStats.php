<?php

namespace App\Services\Analytics;

use App\Models\Article;
use App\Models\ArticleViewHourly;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ArticleRealtimeStats
{
    /**
     * @return array{
     *   total:int,
     *   last_24h:int,
     *   current_hour:int,
     *   hourly:list<array{label:string,views:int}>
     * }
     */
    public function forArticle(Article $article): array
    {
        $total = (int) $article->view_count;
        if (! Schema::hasTable('article_view_hourly')) {
            return [
                'total' => $total,
                'last_24h' => 0,
                'current_hour' => 0,
                'hourly' => [],
            ];
        }

        $since = now()->subHours(23)->startOfHour();

        $rows = ArticleViewHourly::query()
            ->where('article_id', $article->id)
            ->where('hour_start', '>=', $since)
            ->orderBy('hour_start')
            ->get()
            ->keyBy(fn (ArticleViewHourly $row) => $row->hour_start->format('Y-m-d H:00:00'));

        $hourly = [];
        $last24 = 0;
        $currentHour = 0;
        $cursor = $since->copy();

        for ($i = 0; $i < 24; $i++) {
            $key = $cursor->format('Y-m-d H:00:00');
            $views = (int) ($rows->get($key)?->views ?? 0);
            $last24 += $views;
            if ($i === 23) {
                $currentHour = $views;
            }
            $hourly[] = [
                'label' => $cursor->format('H:i'),
                'views' => $views,
            ];
            $cursor = $cursor->addHour();
        }

        return [
            'total' => $total,
            'last_24h' => $last24,
            'current_hour' => $currentHour,
            'hourly' => $hourly,
        ];
    }

    public function incrementHourly(Article $article, int $amount = 1): void
    {
        if (! Schema::hasTable('article_view_hourly')) {
            return;
        }

        $hour = now()->startOfHour();

        $updated = ArticleViewHourly::query()
            ->where('article_id', $article->id)
            ->where('hour_start', $hour)
            ->increment('views', $amount);

        if ($updated === 0) {
            try {
                ArticleViewHourly::query()->create([
                    'article_id' => $article->id,
                    'hour_start' => $hour,
                    'views' => $amount,
                ]);
            } catch (\Throwable) {
                ArticleViewHourly::query()
                    ->where('article_id', $article->id)
                    ->where('hour_start', $hour)
                    ->increment('views', $amount);
            }
        }
    }
}