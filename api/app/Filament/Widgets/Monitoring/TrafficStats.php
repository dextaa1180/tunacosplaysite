<?php

namespace App\Filament\Widgets\Monitoring;

use App\Services\Analytics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrafficStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = 3;

    protected function getStats(): array
    {
        $analytics = app(Analytics::class);
        $visits = $analytics->visits();
        $downloads = $analytics->downloads();

        return [
            Stat::make('Pengunjung hari ini', $visits['today']),
            Stat::make('Pengunjung 7 hari', $visits['week']),
            Stat::make('Pengunjung 30 hari', $visits['month']),
            Stat::make('Unduhan hari ini', $downloads['today']),
            Stat::make('Unduhan 7 hari', $downloads['week']),
            Stat::make('Unduhan 30 hari', $downloads['month']),
        ];
    }
}
