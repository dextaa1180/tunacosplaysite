<?php

namespace App\Http\Resources;

use App\Models\Cosplayer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Cosplayer
 */
class CosplayerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'avatar' => PostCardResource::file($this->avatar),
            'bio' => $this->bio,
            'socialUrl' => $this->social_url,
            'posts' => $this->posts_count,
            'views' => (int) $this->views,
            'photos' => (int) $this->photos,
            'videos' => (int) $this->videos,
        ];
    }
}
