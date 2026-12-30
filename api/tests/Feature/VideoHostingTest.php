<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoHostingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        Storage::fake('public');
        Storage::disk('public')->put('posts/media/v.mp4', 'video');
        Http::preventStrayRequests();
    }

    private function upload(): Media
    {
        return Post::factory()->create()->media()->create(['type' => 'video', 'path' => 'posts/media/v.mp4']);
    }

    public function test_an_uploaded_video_moves_to_doodstream_when_a_key_is_set(): void
    {
        config(['services.doodstream.key' => 'kunci']);
        Http::fake([
            'doodapi.co/*' => Http::response(['status' => 200, 'result' => 'https://up.dood.test/upload']),
            'up.dood.test/*' => Http::response(['status' => 200, 'result' => [[
                'filecode' => 'abc', 'protected_embed' => 'https://dood.test/e/abc', 'splash_img' => 'https://img.test/a.jpg',
            ]]]),
        ]);

        $media = $this->upload()->fresh();

        $this->assertNull($media->path);
        $this->assertSame('https://dood.test/e/abc', $media->url);
        $this->assertSame('https://img.test/a.jpg', $media->poster_url);
        Storage::disk('public')->assertMissing('posts/media/v.mp4');

        // Form admin yang masih terbuka mengirim lagi jalur file yang sudah dipindahkan.
        $media->update(['path' => 'posts/media/v.mp4', 'url' => null]);

        $this->assertSame('https://dood.test/e/abc', $media->fresh()->url);
        $this->assertNull($media->fresh()->path);
    }

    public function test_the_local_file_is_kept_when_doodstream_fails(): void
    {
        config(['services.doodstream.key' => 'kunci']);
        Http::fake(['doodapi.co/*' => Http::response(['status' => 403, 'msg' => 'Wrong key'])]);

        $media = $this->upload()->fresh();

        $this->assertSame('posts/media/v.mp4', $media->path);
        Storage::disk('public')->assertExists('posts/media/v.mp4');
    }

    public function test_nothing_is_sent_without_a_key(): void
    {
        config(['services.doodstream.key' => null]);

        $this->assertSame('posts/media/v.mp4', $this->upload()->fresh()->path);
        Http::assertNothingSent();
    }
}
