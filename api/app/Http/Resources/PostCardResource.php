<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'cosplayer' => ['name' => $this->cosplayer->name, 'slug' => $this->cosplayer->slug],
            'category' => $this->category ? ['name' => $this->category->name, 'slug' => $this->category->slug] : null,
            'character' => $this->character,
            'series' => $this->series ? ['name' => $this->series, 'slug' => $this->series_slug] : null,
            'tags' => $this->tags ?? [],
            'thumbnail' => self::file($this->thumbnail),
            'photoCount' => $this->photo_count,
            'videoCount' => $this->video_count,
            'views' => $this->total_views,
            'periodViews' => $this->whenHas('period_views'),
            'publishedAt' => $this->published_at->toIso8601String(),
        ];
    }

    /** Alamat relatif, supaya sama untuk localhost maupun domain nanti. */
    public static function file(?string $path): ?string
    {
        return $path ? '/storage/'.ltrim($path, '/') : null;
    }
}
