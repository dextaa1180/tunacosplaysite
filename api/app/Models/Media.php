<?php

namespace App\Models;

use App\Services\DoodStream;
use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

use function Illuminate\Support\defer;

class Media extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (Media $media) {
            // Form yang masih terbuka bisa mengirim jalur file yang sudah diganti atau dipindahkan.
            if ($media->exists && $media->isDirty('path') && (! $media->path || ! Storage::disk('public')->exists($media->path))) {
                $movedAway = $media->getOriginal('path') === null && $media->getOriginal('url') && ! $media->url;
                if ($movedAway) {
                    $media->url = $media->getOriginal('url');
                    $media->path = null;
                } elseif ($media->path && $media->getOriginal('path')) {
                    $media->path = $media->getOriginal('path');
                }
            }

            $optimizer = app(ImageOptimizer::class);
            if ($media->path && $media->isDirty('path') && $media->type === 'image') {
                $media->path = $optimizer->optimize($media->path, ImageOptimizer::PREVIEW);
            }
            if ($media->poster && $media->isDirty('poster')) {
                $media->poster = $optimizer->optimize($media->poster, ImageOptimizer::COVER);
            }
        });

        static::saved(function (Media $media) {
            if ($media->type === 'video' && $media->path && app(DoodStream::class)->enabled()) {
                $id = $media->id;
                defer(fn () => app(DoodStream::class)->upload($id), "doodstream-{$id}");
            }
        });
    }
}
