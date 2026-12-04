<?php

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\ArticleStatsOverview;
use App\Filament\Widgets\Concerns\HasCompactChartOptions;
use App\Models\User;
use App\Services\Dashboard\ReportsService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class TopCategoriesChart extends ChartWidget
{
    use HasCompactChartOptions;
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'پرتکرارترین دسته‌ها';

    protected ?string $maxHeight = '220px';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return ArticleStatsOverview::canView();
    }

    protected function getData(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $siteId = filled($this->pageFilters['site_id'] ?? null) ? (int) $this->pageFilters['site_id'] : null;
        $from = filled($this->pageFilters['from'] ?? null) ? Carbon::parse($this->pageFilters['from'])->startOfDay() : null;
        $to = filled($this->pageFilters['to'] ?? null) ? Carbon::parse($this->pageFilters['to'])->endOfDay() : null;

        $rows = app(ReportsService::class)->topCategories($user, $siteId, 8, $from, $to);
        $palette = ['#168de0', '#21bac5', '#0f9ea8', '#3b82f6', '#6366f1', '#14b8a6', '#0f766e', '#38bdf8'];
        $count = max(1, $rows->count());

        return [
            'datasets' => [
                [
                    'label' => 'تعداد خبر',
                    'data' => $rows->pluck('aggregate')->map(fn ($v) => (int) $v)->all(),
                    'backgroundColor' => array_slice($palette, 0, $count),
                    'borderRadius' => 6,
                    'barThickness' => 12,
                ],
            ],
            'labels' => $rows->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getOptions(): ?array
    {
        return $this->compactChartOptions(horizontalBars: true);
    }
}
