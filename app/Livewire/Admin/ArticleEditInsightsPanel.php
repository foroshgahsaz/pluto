<?php

namespace App\Livewire\Admin;

use App\Models\Article;
use App\Services\Analytics\ArticleRealtimeStats;
use App\Services\Editorial\ArticleEditLockService;
use App\Support\PersianDate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ArticleEditInsightsPanel extends Component
{
    public int $articleId;

    public bool $editLockBlocked = false;

    public string $editLockHolder = '';

    /** @var array<string, mixed> */
    public array $stats = [];

    public function mount(int $articleId): void
    {
        $this->articleId = $articleId;
        $this->refreshState();
    }

    public function refreshState(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $article = Article::query()->withoutGlobalScopes()->find($this->articleId);
        if (! $article) {
            return;
        }

        $locks = app(ArticleEditLockService::class);
        if ($locks->isLockedByOther($article, $user)) {
            $this->editLockBlocked = true;
            $this->editLockHolder = $locks->currentLock($article)?->user?->name ?? 'کاربر دیگر';

            return;
        }

        $locks->acquire($article, $user);
        $this->editLockBlocked = false;
        $this->editLockHolder = '';

        $raw = app(ArticleRealtimeStats::class)->forArticle($article);
        $this->stats = [
            'total' => PersianDate::persianDigits(number_format($raw['total'])),
            'last_24h' => PersianDate::persianDigits(number_format($raw['last_24h'])),
            'current_hour' => PersianDate::persianDigits(number_format($raw['current_hour'])),
            'max_hourly' => max(1, max(array_column($raw['hourly'], 'views') ?: [1])),
            'hourly' => array_map(fn (array $row): array => [
                'label' => PersianDate::persianDigits($row['label']),
                'views' => (int) $row['views'],
                'pct' => (int) round(($row['views'] / max(1, max(array_column($raw['hourly'], 'views') ?: [1]))) * 100),
            ], $raw['hourly']),
        ];
    }

    public function prolongEditLock(): void
    {
        $user = auth()->user();
        if (! $user || $this->editLockBlocked) {
            return;
        }

        $article = Article::query()->withoutGlobalScopes()->find($this->articleId);
        if ($article) {
            app(ArticleEditLockService::class)->heartbeat($article, $user);
        }

        $this->refreshState();
    }

    public function render(): View
    {
        return view('livewire.admin.article-edit-insights-panel');
    }
}