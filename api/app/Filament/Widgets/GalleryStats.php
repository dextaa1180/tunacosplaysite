<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use App\Models\Post;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GalleryStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = Event::whereDate('day', now()->toDateString());

        return [
            Stat::make('Post terbit', Post::published()->count())
                ->description(Post::where('status', 'draft')->count().' masih draf'),
            Stat::make('Dilihat hari ini', (clone $today)->where('type', 'view')->count()),
            Stat::make('Unduhan hari ini', (clone $today)->where('type', 'download')->count()),
        ];
    }
}
