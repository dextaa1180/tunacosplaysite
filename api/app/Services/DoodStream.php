<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Memindahkan video pratinjau ke DoodStream. Kalau gagal, file lokal tetap dipakai. */
class DoodStream
{
    public function enabled(): bool
    {
        return filled(config('services.doodstream.key'));
    }

    public function upload(int $mediaId): void
    {
        $media = Media::find($mediaId);
        $disk = Storage::disk('public');
        if (! $this->enabled() || ! $media || ! $media->path || ! $disk->exists($media->path)) {
            return;
        }

        set_time_limit(600);
        $key = config('services.doodstream.key');

        $stream = null;

        try {
            $server = Http::timeout(30)->get('https://doodapi.co/api/upload/server', ['key' => $key])->json();
            if (($server['status'] ?? null) !== 200 || ! str_starts_with((string) ($server['result'] ?? ''), 'https://')) {
                throw new \RuntimeException($server['msg'] ?? 'Server unggah tidak tersedia');
            }

            $stream = $disk->readStream($media->path);
            $separator = str_contains($server['result'], '?') ? '&' : '?';
            $result = Http::timeout(540)->attach('file', $stream, basename($media->path))
                ->post($server['result'].$separator.urlencode($key), ['api_key' => $key])
                ->json('result.0');

            $embed = collect([$result['protected_embed'] ?? null, $result['download_url'] ?? null])
                ->first(fn (?string $url): bool => str_starts_with((string) $url, 'https://'));
            if (! $embed) {
                throw new \RuntimeException('DoodStream tidak mengembalikan alamat video');
            }
        } catch (\Throwable $e) {
            // Alamat permintaan memuat API key, jadi pesan dari HTTP client tidak dicatat.
            Log::warning('Unggah ke DoodStream gagal', ['media' => $mediaId, 'error' => $e instanceof \RuntimeException ? $e->getMessage() : $e::class]);

            return;
        } finally {
            // Windows tidak bisa menghapus file yang alirannya masih terbuka.
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $file = $media->path;
        $poster = ($result['splash_img'] ?? null) ?: ($result['single_img'] ?? null);
        $media->forceFill(['url' => $embed, 'path' => null, 'poster_url' => $poster])->saveQuietly();
        $disk->delete($file);
    }
}
