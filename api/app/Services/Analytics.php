<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Post;
use App\Models\SiteVisit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Angka untuk halaman Monitoring. Semuanya unik per pengunjung per hari. */
class Analytics
{
    /** @return array{today: int, week: int, month: int} */
    public function visits(): array
    {
        return $this->periods(SiteVisit::query());
    }

    /** @return array{today: int, week: int, month: int} */
    public function downloads(): array
    {
        return $this->periods(Event::where('type', 'download'));
    }

    /** @return list<array{label: string, visits: int, downloads: int}> */
    public function hourly(): array
    {
        return $this->series(now()->startOfHour()->subHours(23), 24, 'addHour', 'Y-m-d H', 'H:00');
    }

    /** @return list<array{label: string, visits: int, downloads: int}> */
    public function daily(): array
    {
        return $this->series(today()->subDays(6), 7, 'addDay', 'Y-m-d', 'd/m');
    }

    /** @return list<array{id: int, title: string, cosplayer: string, views: int, downloads: int}> */
    public function topContent(int $limit = 10): array
    {
        $since = today()->subDays(29);
        $counter = fn (string $type) => fn (Builder $query) => $query->where('type', $type)->whereDate('day', '>=', $since);

        return Post::with('cosplayer')
            ->whereHas('events', fn (Builder $query) => $query->whereDate('day', '>=', $since))
            ->withCount(['events as views_count' => $counter('view'), 'events as downloads_count' => $counter('download')])
            ->get()
            ->sortBy([
                fn (Post $a, Post $b): int => ($b->views_count + $b->downloads_count) <=> ($a->views_count + $a->downloads_count),
                fn (Post $a, Post $b): int => $b->downloads_count <=> $a->downloads_count,
            ])
            ->take($limit)
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'cosplayer' => $post->cosplayer->name,
                'views' => $post->views_count,
                'downloads' => $post->downloads_count,
            ])->values()->all();
    }

    /** @return array{today: int, week: int, month: int} */
    private function periods(Builder $query): array
    {
        $since = fn (int $days): int => (clone $query)->whereDate('day', '>=', today()->subDays($days))->count();

        return ['today' => $since(0), 'week' => $since(6), 'month' => $since(29)];
    }

    /** @return list<array{label: string, visits: int, downloads: int}> */
    private function series(Carbon $start, int $length, string $step, string $key, string $label): array
    {
        $count = fn (Builder $query) => $query->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn (Carbon $time) => $time->format($key));
        $visits = $count(SiteVisit::query());
        $downloads = $count(Event::where('type', 'download'));

        $points = [];
        for ($time = $start->copy(), $i = 0; $i < $length; $i++, $time->{$step}()) {
            $points[] = [
                'label' => $time->format($label),
                'visits' => $visits[$time->format($key)] ?? 0,
                'downloads' => $downloads[$time->format($key)] ?? 0,
            ];
        }

        return $points;
    }
}
