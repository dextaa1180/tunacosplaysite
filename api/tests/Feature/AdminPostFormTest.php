<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Models\Cosplayer;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPostFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_publish_a_post_with_uploads_and_download_link(): void
    {
        $cosplayer = Cosplayer::factory()->create();

        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Set Uji Unggah',
                'cosplayer_id' => $cosplayer->id,
                'series' => 'Seri Uji',
                'tags' => ['armor'],
                'status' => 'published',
                'thumbnail' => UploadedFile::fake()->image('poster.jpg', 600, 900),
                'media' => [['type' => 'image', 'path' => [UploadedFile::fake()->image('satu.jpg')]]],
                'downloadLinks' => [['provider' => 'gofile', 'url' => 'https://gofile.io/d/uji']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame('set-uji-unggah', $post->slug);
        $this->assertSame('seri-uji', $post->series_slug);
        Storage::disk('public')->assertExists($post->thumbnail);
        Storage::disk('public')->assertExists($post->media()->sole()->path);
        $this->assertSame('gofile', $post->downloadLinks()->sole()->provider);
        $this->getJson('/api/v1/posts/set-uji-unggah')->assertOk()->assertJsonCount(1, 'data.media');
    }

    public function test_unsafe_links_and_files_are_rejected(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Set Ditolak',
                'cosplayer_id' => Cosplayer::factory()->create()->id,
                'status' => 'published',
                'thumbnail' => UploadedFile::fake()->create('jahat.svg', 5, 'image/svg+xml'),
                'downloadLinks' => [['provider' => 'gofile', 'url' => 'javascript:alert(1)']],
            ])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertDatabaseCount('posts', 0);
    }
}
