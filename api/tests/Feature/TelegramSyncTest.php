<?php

namespace Tests\Feature;

use App\Models\Cosplayer;
use App\Models\Post;
use App\Models\TelegramMessage;
use App\Services\TelegramSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        config([
            'services.telegram.token' => '123:abc',
            'services.telegram.channel' => '-100',
            'services.telegram.site_url' => 'https://tuna.test',
        ]);
        Http::preventStrayRequests();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]])]);
    }

    private function draftWithLinks(): Post
    {
        $post = Post::factory()->draft()->create([
            'title' => 'Set A & <B>',
            'cosplayer_id' => Cosplayer::factory()->create(['name' => 'Rin']),
            'character' => 'Kafka',
            'series' => 'Star Rail',
            'photo_count' => 40,
            'video_count' => 1,
            'file_size' => '1.2 GB',
        ]);
        $post->downloadLinks()->create(['provider' => 'gofile', 'url' => 'https://gofile.io/d/x']);
        $post->downloadLinks()->create(['provider' => 'terabox', 'url' => 'https://terabox.com/s/y']);

        return $post;
    }

    /** @return list<Request> */
    private function calls(string $method): array
    {
        return Http::recorded(fn (Request $request) => str_ends_with($request->url(), "/{$method}"))
            ->map(fn (array $pair) => $pair[0])->values()->all();
    }

    public function test_publishing_sends_the_full_message(): void
    {
        $post = $this->draftWithLinks();
        Http::assertNothingSent();

        $post->update(['status' => 'published']);

        [$request] = $this->calls('sendMessage');
        $text = $request['text'];
        $this->assertSame('HTML', $request['parse_mode']);
        $this->assertSame('-100', $request['chat_id']);
        $this->assertStringContainsString('ASUPAN ('.$post->created_at->format('d/m/y').')', $text);
        $this->assertStringContainsString('Set A &amp; &lt;B&gt;', $text);
        $this->assertStringContainsString('Cosplayer: Rin', $text);
        $this->assertStringContainsString('Appear In: Star Rail', $text);
        $this->assertStringContainsString('Photos: 40 photos', $text);
        $this->assertStringContainsString('Videos: 1 video', $text);
        $this->assertStringContainsString("<a href=\"https://tuna.test/post/{$post->slug}\">[ Preview ]</a> | <a href=\"https://terabox.com/s/y\">[ Terabox ]</a> | <a href=\"https://gofile.io/d/x\">[ Gofile ]</a>", $text);
        $this->assertStringContainsString('Etalase Tuna', $text);
        $this->assertSame(77, TelegramMessage::sole()->message_id);
    }

    public function test_updating_a_published_post_edits_the_same_message(): void
    {
        $post = $this->draftWithLinks();
        $post->update(['status' => 'published']);
        $post->update(['title' => 'Judul baru']);

        $this->assertCount(1, $this->calls('sendMessage'));
        [$edit] = $this->calls('editMessageText');
        $this->assertSame(77, $edit['message_id']);
        $this->assertStringContainsString('Judul baru', $edit['text']);
    }

    public function test_unpublishing_deletes_the_message(): void
    {
        $post = $this->draftWithLinks();
        $post->update(['status' => 'published']);
        $post->update(['status' => 'archived']);

        $this->assertSame(77, $this->calls('deleteMessage')[0]['message_id']);
        $this->assertDatabaseCount('telegram_messages', 0);
    }

    public function test_deleting_a_post_deletes_the_message(): void
    {
        $post = $this->draftWithLinks();
        $post->update(['status' => 'published']);
        $post->delete();

        $this->assertCount(1, $this->calls('deleteMessage'));
    }

    public function test_every_active_channel_receives_the_message(): void
    {
        app(TelegramSettings::class)->save([
            'bots' => [['id' => 'b1', 'label' => 'Utama', 'token' => '999:zzz']],
            'active_bot' => 'b1',
            'channels' => [
                ['id' => '-1', 'label' => 'Satu', 'active' => true],
                ['id' => '-2', 'label' => 'Dua', 'active' => true],
                ['id' => '-3', 'label' => 'Mati', 'active' => false],
            ],
        ]);

        Post::factory()->create();

        $calls = $this->calls('sendMessage');
        $this->assertSame(['-1', '-2'], array_map(fn (Request $r) => $r['chat_id'], $calls));
        $this->assertStringContainsString('/bot999:zzz/', $calls[0]->url());
    }

    public function test_a_telegram_failure_does_not_block_saving(): void
    {
        Http::swap(new Factory);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'chat not found'], 400)]);

        $post = Post::factory()->create();

        $this->assertModelExists($post);
        $this->assertDatabaseCount('telegram_messages', 0);
    }
}
