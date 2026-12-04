<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasCompactChartOptions;
use App\Models\User;
use App\Services\Dashboard\EditorialDashboardService;
use Filament\Widgets\ChartWidget;

class PublishVolumeChart extends ChartWidget
{
    use HasCompactChartOptions;

    protected ?string $heading = 'حجم انتشار (۱۴ روز اخیر)';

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
        $volume = app(EditorialDashboardService::class)->publishVolumeByDay($user, 14);

        return [
            'datasets' => [
                [
                    'label' => 'منتشر شده',
                    'data' => $volume['data'],
                    'borderColor' => '#168de0',
                    'backgroundColor' => 'rgba(22, 141, 224, 0.18)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 3,
                    'pointHoverRadius' => 5,
                    'pointBackgroundColor' => '#fff',
                    'pointBorderColor' => '#168de0',
                    'pointBorderWidth' => 2,
                ],
            ],
            'labels' => $volume['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getOptions(): ?array
    {
        return $this->compactChartOptions();
    }
}
