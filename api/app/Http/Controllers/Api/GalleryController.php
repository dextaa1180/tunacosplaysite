<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CosplayerResource;
use App\Http\Resources\PostCardResource;
use App\Http\Resources\PostResource;
use App\Models\Category;
use App\Models\Cosplayer;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GalleryController extends Controller
{
    public function posts(Request $request): AnonymousResourceCollection
    {
        $input = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
            'cosplayer' => 'nullable|string|max:100',
            'series' => 'nullable|string|max:100',
            'tag' => 'nullable|string|max:100',
            'sort' => 'nullable|in:latest,popular',
            'video' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:48',
        ]);

        $query = $this->cards()
            ->when($input['category'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('category', 'slug', $slug))
            ->when($input['cosplayer'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('cosplayer', 'slug', $slug))
            ->when($input['series'] ?? null, fn (Builder $q, string $slug) => $q->where('series_slug', $slug))
            ->when($input['tag'] ?? null, fn (Builder $q, string $tag) => $q->whereJsonContains('tags', $tag))
            ->when($input['video'] ?? false, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('video_count', '>', 0)
                ->orWhereHas('media', fn (Builder $m) => $m->where('type', 'video'))));

        if (filled($input['q'] ?? null)) {
            return PostCardResource::collection($this->search($query, $input['q'], $request, $input['per_page'] ?? 24));
        }

        if (($input['sort'] ?? 'latest') === 'popular') {
            $query->orderByDesc('total_views');
        }

        return PostCardResource::collection(
            $query->orderByDesc('published_at')->orderByDesc('id')->paginate($input['per_page'] ?? 24)
        );
    }

    public function post(string $slug): PostResource
    {
        $post = $this->cards()->with(['media', 'downloadLinks'])->where('slug', $slug)->firstOrFail();

        $related = $this->cards()->whereKeyNot($post->id)
            ->where(fn (Builder $q) => $q->where('cosplayer_id', $post->cosplayer_id)
                ->when($post->series_slug, fn (Builder $w, string $series) => $w->orWhere('series_slug', $series)))
            ->latest('published_at')->limit(8)->get();

        return new PostResource($post->setRelation('related', $related));
    }

    /** Peringkat dari kunjungan unik dalam N hari terakhir. */
    public function rankings(Request $request): AnonymousResourceCollection
    {
        $days = (int) ($request->validate(['days' => 'nullable|in:1,3,7'])['days'] ?? 1);
        $since = now()->subDays($days - 1)->toDateString();

        return PostCardResource::collection($this->cards()
            ->withCount(['events as period_views' => fn (Builder $q) => $q->where('type', 'view')->whereDate('day', '>=', $since)])
            ->orderByDesc('period_views')->orderByDesc('total_views')->orderByDesc('published_at')
            ->limit(20)->get());
    }

    public function cosplayers(): AnonymousResourceCollection
    {
        return CosplayerResource::collection($this->people()
            ->whereHas('posts', fn (Builder $q) => $q->published())
            ->orderByDesc('views')->orderBy('name')->get());
    }

    public function cosplayer(string $slug): CosplayerResource
    {
        return new CosplayerResource($this->people()->where('slug', $slug)->firstOrFail());
    }

    public function categories(): JsonResponse
    {
        $categories = Category::withCount(['posts' => fn (Builder $q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')->get();

        return response()->json(['data' => $categories->map(fn (Category $c): array => [
            'name' => $c->name,
            'slug' => $c->slug,
            'count' => $c->posts_count,
        ])]);
    }

    public function event(Request $request, string $slug): Response
    {
        $input = $request->validate([
            'type' => 'required|in:view,download',
            'provider' => 'exclude_unless:type,download|required|in:mediafire,telegram,terabox,gofile',
        ]);
        $post = Post::published()->where('slug', $slug)->firstOrFail();
        $day = now()->toDateString();

        $inserted = DB::table('events')->insertOrIgnore([
            'post_id' => $post->id,
            'type' => $input['type'],
            'provider' => $input['provider'] ?? '',
            'visitor_hash' => hash_hmac('sha256', $request->ip().'|'.$request->userAgent().'|'.$day, config('app.key')),
            'day' => $day,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted && $input['type'] === 'view') {
            Post::whereKey($post->id)->toBase()->increment('total_views');
        }

        return response()->noContent();
    }

    /** Kunjungan situs: satu baris per pengunjung per hari. */
    public function visit(Request $request): Response
    {
        $input = $request->validate(['path' => 'required|string|max:300', 'visitorId' => 'nullable|string|max:100']);
        $path = parse_url($input['path'], PHP_URL_PATH) ?: '/';
        if (preg_match('#^/(api|tuna-console|storage)(/|$)#', $path)) {
            return response()->noContent();
        }

        $visitor = ($input['visitorId'] ?? null) ?: $request->ip();
        $day = now()->toDateString();
        $hash = hash_hmac('sha256', $visitor.'|'.$request->userAgent(), config('app.key'));

        DB::table('site_visits')->upsert([[
            'day' => $day,
            'visitor_hash' => $hash,
            'first_path' => $path,
            'last_path' => $path,
            'referrer' => Str::limit((string) $request->input('referrer'), 497) ?: null,
            'user_agent' => Str::limit((string) $request->userAgent(), 497) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['day', 'visitor_hash'], ['last_path', 'updated_at']);

        return response()->noContent();
    }

    /**
     * Semua kata dicari di judul, cosplayer, karakter, seri, kategori, tag, dan deskripsi.
     * Cocok di judul bernilai paling tinggi. Dihitung di PHP supaya sama di SQLite, MySQL, dan PostgreSQL.
     */
    private function search(Builder $query, string $term, Request $request, int $perPage): LengthAwarePaginator
    {
        $terms = preg_split('/\s+/u', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY);

        $ranked = $query->get()->map(function (Post $post) use ($terms): array {
            $fields = array_map(fn (?string $value): string => mb_strtolower((string) $value), [
                $post->title, $post->cosplayer->name, $post->character, $post->series,
                $post->category?->name.' '.implode(' ', $post->tags ?? []), $post->description,
            ]);
            $weights = [12, 10, 8, 6, 4, 1];
            $score = 0;
            foreach ($terms as $word) {
                foreach ($fields as $index => $field) {
                    if (str_contains($field, $word)) {
                        $score += $weights[$index];
                        break;
                    }
                }
            }

            return ['post' => $post, 'score' => $score];
        })->where('score', '>', 0)->sortBy([
            ['score', 'desc'],
            fn (array $a, array $b): int => $b['post']->total_views <=> $a['post']->total_views,
        ])->pluck('post')->values();

        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator($ranked->forPage($page, $perPage)->values(), $ranked->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    private function cards(): Builder
    {
        return Post::published()->with(['cosplayer', 'category']);
    }

    private function people(): Builder
    {
        return Cosplayer::query()
            ->withCount(['posts' => fn (Builder $q) => $q->published()])
            ->withSum(['posts as views' => fn (Builder $q) => $q->published()], 'total_views')
            ->withSum(['posts as photos' => fn (Builder $q) => $q->published()], 'photo_count')
            ->withSum(['posts as videos' => fn (Builder $q) => $q->published()], 'video_count');
    }
}
