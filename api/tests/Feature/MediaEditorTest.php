<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Cosplayer;
use App\Models\Post;
use App\Models\User;
use App\Services\VideoEmbed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaEditorTest extends TestCase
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

    /** @return array<string, array{string, string}> */
    public static function embeds(): array
    {
        return [
            'doodstream download page' => ['https://dood.to/d/xyz', 'https://dood.to/e/xyz'],
            'iframe code' => ['<iframe src="https://doodstream.com/e/abc" allowfullscreen></iframe>', 'https://doodstream.com/e/abc'],
            'generic embed' => ['https://player.test/embed/123', 'https://player.test/embed/123'],
            'direct file' => ['https://cdn.test/a/clip.mp4', 'https://cdn.test/a/clip.mp4'],
            'ordinary page' => ['https://example.test/artikel', ''],
            'insecure' => ['http://dood.to/e/xyz', ''],
            'script' => ['javascript:alert(1)', ''],
        ];
    }

    #[DataProvider('embeds')]
    public function test_video_links_are_normalized(string $input, string $expected): void
    {
        $this->assertSame($expected, VideoEmbed::normalize($input));
    }

    public function test_many_files_can_be_uploaded_at_once_and_are_appended_in_order(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Banyak File',
                'cosplayer_id' => Cosplayer::factory()->create()->id,
                'status' => 'draft',
                'thumbnail' => UploadedFile::fake()->image('p.jpg', 600, 900),
                'bulk_media' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->create('b.mp4', 10, 'video/mp4')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame(['image', 'video'], $post->media()->pluck('type')->all());

        Livewire::test(EditPost::class, ['record' => $post->id])
            ->fillForm(['bulk_media' => [UploadedFile::fake()->image('c.jpg')]])
            ->call('save')
            ->assertHasNoFormErrors()
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['image', 'video', 'image'], $post->media()->pluck('type')->all());
    }

    public function test_pasted_embed_code_and_a_custom_slug_are_saved(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Judul Panjang Sekali',
                'slug' => 'pendek',
                'cosplayer_id' => Cosplayer::factory()->create()->id,
                'status' => 'draft',
                'thumbnail' => UploadedFile::fake()->image('p.jpg', 600, 900),
                'media' => [['type' => 'video', 'url' => '<iframe src="https://dood.to/e/abc"></iframe>']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('pendek', Post::sole()->slug);
        $this->assertSame('https://dood.to/e/abc', Post::sole()->media()->sole()->url);
    }

    public function test_large_images_are_shrunk_to_webp_and_survive_a_second_save(): void
    {
        $path = UploadedFile::fake()->image('besar.jpg', 2400, 3600)->store('posts/thumbnails', 'public');

        $post = Post::factory()->create(['thumbnail' => $path]);

        $this->assertStringEndsWith('.webp', $post->thumbnail);
        Storage::disk('public')->assertMissing($path);
        [$width, $height] = getimagesize(Storage::disk('public')->path($post->thumbnail));
        $this->assertSame([1067, 1600], [$width, $height]);

        $webp = $post->thumbnail;
        $post->update(['thumbnail' => $path]);

        $this->assertSame($webp, $post->fresh()->thumbnail);
    }

    public function test_a_file_that_is_not_an_image_is_left_alone(): void
    {
        Storage::disk('public')->put('posts/thumbnails/rusak.jpg', 'bukan gambar');

        $post = Post::factory()->create(['thumbnail' => 'posts/thumbnails/rusak.jpg']);

        $this->assertSame('posts/thumbnails/rusak.jpg', $post->thumbnail);
    }

    public function test_uploaded_files_are_linked_relative_to_the_address_in_use(): void
    {
        // Alamat absolut membuat pratinjau di admin diblokir bila situs dibuka lewat host lain.
        $this->assertSame('/storage/posts/a.jpg', Storage::build(config('filesystems.disks.public'))->url('posts/a.jpg'));
    }
}
