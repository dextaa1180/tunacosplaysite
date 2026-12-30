<?php

namespace App\Http\Resources;

use App\Models\DownloadLink;
use App\Models\Media;
use Illuminate\Http\Request;

class PostResource extends PostCardResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'heroImage' => self::file($this->hero_image),
            'description' => $this->description,
            'fileSize' => $this->file_size,
            'unzipPassword' => $this->unzip_password,
            'media' => $this->media->map(fn (Media $media): array => [
                'id' => $media->id,
                'type' => $media->type,
                'url' => self::file($media->path) ?? $media->url,
                'poster' => self::file($media->poster) ?? $media->poster_url,
                'alt' => $media->alt ?: $this->title,
            ])->filter(fn (array $media): bool => filled($media['url']))->values(),
            'downloads' => $this->downloadLinks->map(fn (DownloadLink $link): array => [
                'provider' => $link->provider,
                'url' => $link->url,
            ]),
            'related' => PostCardResource::collection($this->whenLoaded('related')),
        ];
    }
}
