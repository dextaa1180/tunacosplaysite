<?php

namespace App\Filament\Widgets\Monitoring;

use App\Services\Analytics;
use Filament\Widgets\ChartWidget;

class DailyTraffic extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $heading = '7 hari terakhir';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $points = app(Analytics::class)->daily();

        return [
            'labels' => array_column($points, 'label'),
            'datasets' => [
                ['label' => 'Pengunjung', 'data' => array_column($points, 'visits'), 'borderColor' => '#60a5fa'],
                ['label' => 'Unduhan', 'data' => array_column($points, 'downloads'), 'borderColor' => '#34d399'],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
