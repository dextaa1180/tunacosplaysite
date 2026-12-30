<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Cosplayer;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortedPublicApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_video_filter_returns_only_sets_with_video(): void
    {
        $counted = Post::factory()->create(['video_count' => 2]);
        $previewed = Post::factory()->create();
        $previewed->media()->create(['type' => 'video', 'url' => 'https://dood.to/e/a']);
        Post::factory()->create();

        $slugs = $this->getJson('/api/v1/posts?video=1')->assertOk()->json('data.*.slug');

        $this->assertEqualsCanonicalizing([$counted->slug, $previewed->slug], $slugs);
    }

    public function test_search_ranks_title_matches_first_and_also_reads_tags_description_and_category(): void
    {
        $inDescription = Post::factory()->create(['title' => 'Satu', 'description' => 'kostum Kimono merah', 'total_views' => 50]);
        $inTitle = Post::factory()->create(['title' => 'Kimono Malam']);
        $inTag = Post::factory()->create(['title' => 'Dua', 'tags' => ['kimono']]);
        $inCategory = Post::factory()->create(['title' => 'Tiga', 'category_id' => Category::factory()->create(['name' => 'Kimono'])]);
        Post::factory()->create(['title' => 'Lain']);

        $response = $this->getJson('/api/v1/posts?q=KIMONO&per_page=2')->assertOk()->assertJsonPath('meta.total', 4);

        $this->assertSame($inTitle->slug, $response->json('data.0.slug'));
        $second = $this->getJson('/api/v1/posts?q=kimono&per_page=2&page=2')->json('data.*.slug');
        $this->assertContains($inDescription->slug, $second);
        $all = $this->getJson('/api/v1/posts?q=kimono')->json('data.*.slug');
        $this->assertContains($inTag->slug, $all);
        $this->assertContains($inCategory->slug, $all);
    }

    public function test_cosplayers_report_their_photo_and_video_totals(): void
    {
        $cosplayer = Cosplayer::factory()->create();
        Post::factory()->count(2)->create(['cosplayer_id' => $cosplayer, 'photo_count' => 10, 'video_count' => 1]);
        Post::factory()->draft()->create(['cosplayer_id' => $cosplayer, 'photo_count' => 99]);

        $this->getJson('/api/v1/cosplayers')->assertOk()
            ->assertJsonPath('data.0.photos', 20)
            ->assertJsonPath('data.0.videos', 2);
    }
}
