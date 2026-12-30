<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasUniqueSlug
{
    protected static function bootHasUniqueSlug(): void
    {
        static::saving(function ($model) {
            if (filled($model->slug) && ! $model->isDirty('slug')) {
                return;
            }
            // Nama beraksara Jepang menghasilkan slug kosong, jadi perlu cadangan.
            $base = Str::slug($model->slug ?: ($model->title ?? $model->name)) ?: Str::lower(Str::random(8));
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->whereKeyNot($model->getKey())->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $model->slug = $slug;
        });
    }
}
