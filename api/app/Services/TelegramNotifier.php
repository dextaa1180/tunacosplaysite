<?php

namespace App\Services;

use App\Models\Post;
use App\Models\TelegramMessage;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Menjaga pesan channel tetap sama dengan post: kirim saat terbit,
 * edit saat berubah, hapus saat ditarik atau dihapus.
 */
class TelegramNotifier
{
    private const PROVIDERS = ['terabox' => 'Terabox', 'mediafire' => 'Mediafire', 'gofile' => 'Gofile', 'telegram' => 'Telegram Backup'];

    public function __construct(private TelegramSettings $settings) {}

    public function sync(int $postId): void
    {
        Cache::lock("telegram-post-{$postId}", 60)->get(function () use ($postId): void {
            $post = Post::with(['cosplayer', 'downloadLinks'])->find($postId);

            if (! $post || $post->status !== 'published' || $post->published_at?->isFuture()) {
                $this->delete(TelegramMessage::where('post_id', $postId)->get());

                return;
            }

            $channels = $this->settings->channelIds();
            if (! $this->settings->token() || $channels === []) {
                return;
            }

            $text = $this->message($post);
            foreach ($channels as $chatId) {
                $this->publish($post->id, $chatId, $text);
            }
        });
    }

    /** @param  Collection<int, TelegramMessage>  $messages */
    public function delete(Collection $messages): void
    {
        foreach ($messages as $message) {
            $this->call('deleteMessage', ['chat_id' => $message->chat_id, 'message_id' => $message->message_id]);
            $message->delete();
        }
    }

    private function publish(int $postId, string $chatId, string $text): void
    {
        $options = ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]];
        $existing = TelegramMessage::where('post_id', $postId)->where('chat_id', $chatId)->first();

        if ($existing) {
            $this->call('editMessageText', $options + ['message_id' => $existing->message_id]);

            return;
        }

        $response = $this->call('sendMessage', $options);
        if ($messageId = $response?->json('result.message_id')) {
            TelegramMessage::create(['post_id' => $postId, 'chat_id' => $chatId, 'message_id' => $messageId]);
        }
    }

    /** @param  array<string, mixed>  $data */
    private function call(string $method, array $data): ?Response
    {
        $token = $this->settings->token();
        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/{$method}", $data);
        } catch (\Throwable $e) {
            // Pesan exception memuat URL berisi token, jadi hanya jenisnya yang dicatat.
            Log::warning('Telegram tidak bisa dihubungi', ['method' => $method, 'error' => $e::class]);

            return null;
        }

        $description = (string) $response->json('description');
        if (! $response->successful() && ! str_contains($description, 'message is not modified')) {
            Log::warning('Telegram menolak permintaan', ['method' => $method, 'status' => $response->status(), 'description' => $description]);

            return null;
        }

        return $response;
    }

    private function message(Post $post): string
    {
        $settings = $this->settings->get();
        $links = collect(['[ Preview ]' => "{$settings['site_url']}/post/{$post->slug}"]);
        foreach (self::PROVIDERS as $provider => $label) {
            if ($link = $post->downloadLinks->firstWhere('provider', $provider)) {
                $links["[ {$label} ]"] = $link->url;
            }
        }
        $count = fn (int $number, string $word): string => "{$number} {$word}".($number === 1 ? '' : 's');

        return implode("\n", [
            '📌 '.e($settings['post_label']).' ('.$post->created_at->format('d/m/y').')',
            '',
            e($post->title),
            '',
            '👤 Cosplayer: '.e($post->cosplayer->name),
            '🎭 Character: '.e($post->character ?: '-'),
            '✨ Appear In: '.e($post->series ?: '-'),
            '',
            '🖼 Photos: '.$count($post->photo_count, 'photo'),
            '🎬 Videos: '.$count($post->video_count, 'video'),
            '📦 File Size: '.e($post->file_size ?: '-'),
            '',
            'Preview & Download di website ⬇️',
            'Link:',
            '➡️ '.$links->map(fn (string $url, string $label): string => '<a href="'.e($url).'">'.e($label).'</a>')->implode(' | '),
            '❗️ Yang dari tiktok gabung channel dulu atau salin aja terus buka di browser kalian masing masing, kalau langsung kalian buka dari tiktok gak bakal bisa.',
            '',
            'KUNJUNGI ETALASE TUNA 🛍',
            '➡️ <a href="'.e($settings['shop_url']).'">Etalase Tuna</a>',
            '',
            'Thank you | Terima Kasih 🥰',
        ]);
    }
}
