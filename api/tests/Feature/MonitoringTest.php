<?php

namespace Tests\Feature;

use App\Filament\Pages\Monitoring;
use App\Models\Post;
use App\Models\SiteVisit;
use App\Models\User;
use App\Services\Analytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_is_counted_once_a_day(): void
    {
        $this->postJson('/api/v1/visits', ['path' => '/', 'visitorId' => 'a'])->assertNoContent();
        $this->postJson('/api/v1/visits', ['path' => '/terbaru', 'visitorId' => 'a'])->assertNoContent();
        $this->postJson('/api/v1/visits', ['path' => '/', 'visitorId' => 'b'])->assertNoContent();
        $this->postJson('/api/v1/visits', ['path' => '/tuna-console', 'visitorId' => 'c'])->assertNoContent();

        $this->assertDatabaseCount('site_visits', 2);
        $first = SiteVisit::orderBy('id')->first();
        $this->assertSame(['/', '/terbaru'], [$first->first_path, $first->last_path]);
    }

    public function test_totals_and_charts_cover_the_right_periods(): void
    {
        $this->travelTo(now()->setTime(12, 30));
        SiteVisit::factory()->create();
        SiteVisit::factory()->create(['day' => now()->subDays(5), 'created_at' => now()->subDays(5)]);
        SiteVisit::factory()->create(['day' => now()->subDays(20), 'created_at' => now()->subDays(20)]);
        Post::factory()->create()->events()->create(['type' => 'download', 'provider' => 'gofile', 'visitor_hash' => 'x', 'day' => now()->toDateString()]);

        $analytics = app(Analytics::class);

        $this->assertSame(['today' => 1, 'week' => 2, 'month' => 3], $analytics->visits());
        $this->assertSame(['today' => 1, 'week' => 1, 'month' => 1], $analytics->downloads());
        $hourly = $analytics->hourly();
        $this->assertCount(24, $hourly);
        $this->assertSame(['label' => '12:00', 'visits' => 1, 'downloads' => 1], end($hourly));
        $daily = $analytics->daily();
        $this->assertCount(7, $daily);
        $this->assertSame(1, $daily[1]['visits']);
    }

    public function test_top_content_is_ranked_by_views_plus_downloads(): void
    {
        [$quiet, $busy] = Post::factory()->count(2)->create();
        $event = fn (Post $post, string $type, string $hash) => $post->events()->create(['type' => $type, 'visitor_hash' => $hash, 'day' => now()->toDateString()]);
        $event($quiet, 'view', 'a');
        $event($busy, 'view', 'a');
        $event($busy, 'download', 'b');

        $top = app(Analytics::class)->topContent();

        $this->assertSame([$busy->id, $quiet->id], array_column($top, 'id'));
        $this->assertSame([1, 1], [$top[0]['views'], $top[0]['downloads']]);
    }

    public function test_the_monitoring_page_is_for_admins_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/tuna-console/monitoring')->assertForbidden();

        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user)->get('/tuna-console/monitoring')->assertOk();
        Livewire::test(Monitoring::class)->assertOk();
    }

    public function test_the_old_admin_address_is_gone(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
        $this->get('/tuna-console/login')->assertOk();
    }
}
