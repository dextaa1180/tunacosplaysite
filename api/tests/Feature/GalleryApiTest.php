<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Cosplayer;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_posts_are_visible(): void
    {
        $shown = Post::factory()->create();
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->create(['published_at' => now()->addDay()]);

        $this->getJson('/api/v1/posts')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $shown->slug);
        $this->getJson("/api/v1/posts/{$draft->slug}")->assertNotFound();
        $this->getJson("/api/v1/posts/{$scheduled->slug}")->assertNotFound();
    }

    public function test_posts_can_be_searched_and_filtered(): void
    {
        $category = Category::factory()->create(['name' => 'Cosplay Game']);
        $cosplayer = Cosplayer::factory()->create(['name' => 'Aoi Demo']);
        $match = Post::factory()->for($cosplayer)->for($category)->create(['series' => 'Bintang Utara', 'tags' => ['armor']]);
        Post::factory()->create();

        foreach (['q=aoi', 'q=bintang', 'category=cosplay-game', 'cosplayer=aoi-demo', 'series=bintang-utara', 'tag=armor'] as $query) {
            $this->getJson("/api/v1/posts?{$query}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $match->slug);
        }
    }

    public function test_a_view_is_counted_once_per_visitor_per_day(): void
    {
        $post = Post::factory()->create();

        $this->postJson("/api/v1/posts/{$post->slug}/events", ['type' => 'view'])->assertNoContent();
        $this->postJson("/api/v1/posts/{$post->slug}/events", ['type' => 'view'])->assertNoContent();

        $this->assertSame(1, $post->fresh()->total_views);
        $this->assertDatabaseCount('events', 1);
        $this->getJson('/api/v1/rankings?days=1')->assertOk()->assertJsonPath('data.0.periodViews', 1);
    }

    public function test_download_event_requires_a_known_provider(): void
    {
        $post = Post::factory()->create();

        $this->postJson("/api/v1/posts/{$post->slug}/events", ['type' => 'download', 'provider' => 'lain'])->assertUnprocessable();
        $this->postJson("/api/v1/posts/{$post->slug}/events", ['type' => 'download', 'provider' => 'gofile'])->assertNoContent();
    }

    public function test_detail_contains_media_downloads_and_related_posts(): void
    {
        $post = Post::factory()->create();
        $post->media()->create(['type' => 'image', 'path' => 'posts/media/a.jpg']);
        $post->downloadLinks()->create(['provider' => 'gofile', 'url' => 'https://gofile.io/d/demo']);
        Post::factory()->for($post->cosplayer)->create();

        $this->getJson("/api/v1/posts/{$post->slug}")->assertOk()
            ->assertJsonPath('data.media.0.url', '/storage/posts/media/a.jpg')
            ->assertJsonPath('data.downloads.0.provider', 'gofile')
            ->assertJsonCount(1, 'data.related');
    }

    public function test_cosplayers_and_categories_report_published_counts(): void
    {
        $cosplayer = Cosplayer::factory()->create();
        Post::factory()->for($cosplayer)->create();
        Post::factory()->for($cosplayer)->draft()->create();

        $this->getJson('/api/v1/cosplayers')->assertOk()->assertJsonPath('data.0.posts', 1);
        $this->getJson("/api/v1/cosplayers/{$cosplayer->slug}")->assertOk()->assertJsonPath('data.posts', 1);
        $this->getJson('/api/v1/categories')->assertOk();
    }

    public function test_admin_pages_render_for_admins_only(): void
    {
        $post = Post::factory()->create();
        $visitor = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->get('/tuna-console')->assertRedirect('/tuna-console/login');
        $this->actingAs($visitor)->get('/tuna-console')->assertForbidden();
        foreach (['/tuna-console', '/tuna-console/posts', '/tuna-console/posts/create', "/tuna-console/posts/{$post->id}/edit", '/tuna-console/categories', '/tuna-console/cosplayers'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }
}
