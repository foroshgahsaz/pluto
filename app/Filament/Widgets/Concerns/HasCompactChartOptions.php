<?php

namespace App\Filament\Widgets\Concerns;

trait HasCompactChartOptions
{
    /**
     * @return array<string, mixed>
     */
    protected function compactChartOptions(bool $horizontalBars = false): array
    {
        $options = [
            'animation' => [
                'duration' => 400,
            ],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
                'tooltip' => [
                    'padding' => 10,
                    'cornerRadius' => 8,
                ],
            ],
            'maintainAspectRatio' => false,
            'layout' => [
                'padding' => [
                    'top' => 4,
                    'bottom' => 0,
                    'left' => 4,
                    'right' => 8,
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'maxRotation' => 0,
                        'autoSkip' => true,
                        'maxTicksLimit' => 8,
                        'font' => [
                            'size' => 11,
                        ],
                    ],
                    'border' => [
                        'display' => false,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'drawBorder' => false,
                    ],
                    'ticks' => [
                        'precision' => 0,
                        'font' => [
                            'size' => 11,
                        ],
                    ],
                    'border' => [
                        'display' => false,
                    ],
                ],
            ],
        ];

        if ($horizontalBars) {
            $options['indexAxis'] = 'y';
            $options['scales']['x']['grid']['display'] = true;
            $options['scales']['x']['grid']['color'] = 'rgba(226, 237, 247, 0.9)';
            $options['scales']['y']['grid']['display'] = false;
        }

        return $options;
    }
}