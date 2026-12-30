<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Services\ImageOptimizer;
use App\Services\TelegramNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

class Post extends Model
{
    use HasFactory, HasUniqueSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tags' => 'array', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            $post->series_slug = $post->series ? (Str::slug($post->series) ?: null) : null;
            if ($post->status === 'published' && ! $post->published_at) {
                $post->published_at = now();
            }

            $post->optimizeCovers();
        });

        static::saved(function (Post $post) {
            // Setelah respons, supaya form admin tidak menunggu dan tautan unduhan sudah tersimpan.
            $id = $post->id;
            defer(fn () => app(TelegramNotifier::class)->sync($id), "telegram-{$id}");
        });

        static::deleted(function (Post $post) {
            $messages = TelegramMessage::where('post_id', $post->id)->get();
            if ($messages->isNotEmpty()) {
                defer(fn () => app(TelegramNotifier::class)->delete($messages), "telegram-delete-{$post->id}");
            }
        });
    }

    private function optimizeCovers(): void
    {
        foreach (['thumbnail', 'hero_image'] as $column) {
            if (! $this->isDirty($column)) {
                continue;
            }
            $path = $this->{$column};
            // Jalur lama yang dikirim ulang oleh form diabaikan.
            if ($path && $this->getOriginal($column) && ! Storage::disk('public')->exists($path)) {
                $this->{$column} = $this->getOriginal($column);
            } elseif ($path) {
                $this->{$column} = app(ImageOptimizer::class)->optimize($path, ImageOptimizer::COVER);
            }
        }
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function cosplayer(): BelongsTo
    {
        return $this->belongsTo(Cosplayer::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('sort_order');
    }

    public function downloadLinks(): HasMany
    {
        return $this->hasMany(DownloadLink::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
