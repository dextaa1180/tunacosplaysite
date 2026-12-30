<?php

namespace App\Services;

/** Menerima tautan video atau kode <iframe> dan mengembalikan alamat yang bisa diputar. */
class VideoEmbed
{
    /** @return string alamat https yang sudah dirapikan, atau teks kosong bila tidak dikenali */
    public static function normalize(?string $input): string
    {
        $value = trim((string) $input);
        if (preg_match('/\bsrc=["\']([^"\']+)["\']/i', $value, $match)) {
            $value = trim($match[1]);
        }

        $parts = parse_url($value);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return '';
        }

        $segments = array_values(array_filter(explode('/', $parts['path'] ?? '')));
        if ($segments === []) {
            return '';
        }

        if (preg_match('/\.(mp4|webm)$/i', end($segments))) {
            return $value;
        }

        $host = preg_replace('/^www\./', '', strtolower($parts['host']));
        if (in_array($host, ['dood.to', 'doodstream.com', 'playmogo.com', 'myvidplay.com'], true)
            || str_ends_with($host, '.doodstream.com') || str_starts_with($host, 'dood.')) {
            return "https://{$parts['host']}/e/".end($segments);
        }

        $first = strtolower($segments[0]);
        $embeddable = in_array($first, ['e', 'embed', 'player', 'v', 'video'], true)
            || collect($segments)->contains(fn (string $segment): bool => str_starts_with(strtolower($segment), 'embed'));

        return $embeddable ? $value : '';
    }
}
