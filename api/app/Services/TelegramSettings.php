<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Koneksi Telegram: beberapa bot (satu aktif) dan beberapa channel.
 * Selama belum disimpan lewat panel admin, nilainya diambil dari .env.
 *
 * @phpstan-type Bot array{id: string, label: string, token: string}
 * @phpstan-type Channel array{id: string, label: string, active: bool}
 * @phpstan-type Settings array{bots: list<Bot>, active_bot: ?string, channels: list<Channel>, post_label: string, shop_url: string, site_url: string}
 */
class TelegramSettings
{
    /** @return Settings */
    public function get(): array
    {
        $saved = Setting::where('key', 'telegram')->first()?->value;
        $channel = (string) config('services.telegram.channel');

        $bots = $saved['bots'] ?? (config('services.telegram.token') ? [['id' => 'env', 'label' => 'Bot dari .env', 'token' => '']] : []);

        return [
            'bots' => $bots,
            'active_bot' => $saved['active_bot'] ?? ($bots[0]['id'] ?? null),
            'channels' => $saved['channels'] ?? ($channel !== '' ? [['id' => $channel, 'label' => $channel, 'active' => true]] : []),
            'post_label' => ($saved['post_label'] ?? null) ?: config('services.telegram.post_label'),
            'shop_url' => ($saved['shop_url'] ?? null) ?: config('services.telegram.shop_url'),
            'site_url' => rtrim(($saved['site_url'] ?? null) ?: config('services.telegram.site_url'), '/'),
        ];
    }

    /**
     * Token yang dikosongkan berarti "biarkan yang lama", karena token tidak pernah dikirim balik ke form.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(array $data): void
    {
        $previous = collect($this->get()['bots'])->keyBy('id');

        $data['bots'] = collect($data['bots'] ?? [])->map(fn (array $bot): array => [
            'id' => $bot['id'],
            'label' => $bot['label'],
            'token' => trim((string) ($bot['token'] ?? '')) ?: ($previous[$bot['id']]['token'] ?? ''),
        ])->values()->all();
        $data['channels'] = collect($data['channels'] ?? [])->map(fn (array $channel): array => [
            'id' => trim((string) $channel['id']),
            'label' => $channel['label'] ?: $channel['id'],
            'active' => (bool) ($channel['active'] ?? false),
        ])->values()->all();

        Setting::updateOrCreate(['key' => 'telegram'], ['value' => $data]);
    }

    public function token(): ?string
    {
        $settings = $this->get();
        $bot = collect($settings['bots'])->firstWhere('id', $settings['active_bot']) ?? ($settings['bots'][0] ?? null);

        return ($bot['token'] ?? '') ?: config('services.telegram.token');
    }

    /** @return list<string> */
    public function channelIds(): array
    {
        return collect($this->get()['channels'])->where('active', true)->pluck('id')->unique()->values()->all();
    }
}
