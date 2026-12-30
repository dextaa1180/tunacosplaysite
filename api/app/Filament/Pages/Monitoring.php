<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Monitoring\DailyTraffic;
use App\Filament\Widgets\Monitoring\HourlyTraffic;
use App\Filament\Widgets\Monitoring\TopContent;
use App\Filament\Widgets\Monitoring\TrafficStats;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Monitoring extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 10;

    protected ?string $subheading = 'Kunjungan dan klik unduhan, dihitung satu kali per pengunjung per hari.';

    protected function getHeaderWidgets(): array
    {
        return [TrafficStats::class, HourlyTraffic::class, DailyTraffic::class, TopContent::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return ['default' => 1, 'xl' => 2];
    }
}
