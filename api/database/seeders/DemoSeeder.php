<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Cosplayer;
use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh untuk mencoba tampilan. Gambarnya digambar sendiri (bukan foto orang).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('DemoSeeder tidak boleh dijalankan di server produksi.');

            return;
        }

        $categories = collect(['Cosplay Game', 'Cosplay Anime', 'Original'])
            ->map(fn (string $name, int $i) => Category::firstOrCreate(['name' => $name], ['sort_order' => $i]));

        $people = collect(['Aoi', 'Rin', 'Sora', 'Mika', 'Yuki', 'Hana'])
            ->map(fn (string $name) => Cosplayer::firstOrCreate(['name' => "{$name} (contoh)"], [
                'bio' => 'Profil contoh. Ganti lewat panel admin.',
            ]));

        foreach (range(1, 30) as $n) {
            $cosplayer = $people[$n % $people->count()];
            $post = Post::firstOrCreate(['title' => "Set contoh {$n} - ".$cosplayer->name], [
                'cosplayer_id' => $cosplayer->id,
                'category_id' => $categories[$n % 3]->id,
                'character' => 'Karakter '.chr(64 + ($n % 8) + 1),
                'series' => 'Seri Contoh '.(($n % 4) + 1),
                'tags' => [['armor', 'kimono', 'seragam'][$n % 3]],
                'thumbnail' => $this->picture("demo/thumb-{$n}.jpg", 600, 900, $n),
                'hero_image' => $this->picture("demo/hero-{$n}.jpg", 1200, 500, $n + 3),
                'photo_count' => 20 + $n,
                'video_count' => $n % 4 === 0 ? 2 : 0,
                'file_size' => (200 + $n * 17).' MB',
                'description' => 'Deskripsi contoh untuk melihat tata letak halaman detail.',
                'status' => 'published',
                'published_at' => now()->subHours($n * 7),
                'total_views' => ($n * 37) % 500,
            ]);

            if ($post->wasRecentlyCreated) {
                foreach (range(1, 6) as $m) {
                    $post->media()->create(['path' => $this->picture("demo/media-{$n}-{$m}.jpg", 600, 900, $n * 7 + $m), 'sort_order' => $m]);
                }
                $post->downloadLinks()->create(['provider' => 'gofile', 'url' => 'https://example.com/contoh']);
                foreach (range(1, ($n * 5) % 13 + 1) as $v) {
                    DB::table('events')->insertOrIgnore([
                        'post_id' => $post->id, 'type' => 'view', 'visitor_hash' => hash('sha256', "demo-{$v}"),
                        'day' => now()->subDays($v % 6)->toDateString(),
                    ]);
                }
            }
        }

        foreach (range(0, 59) as $v) {
            $at = now()->subHours($v * 3);
            DB::table('site_visits')->insertOrIgnore([
                'day' => $at->toDateString(), 'visitor_hash' => hash('sha256', 'demo-visit-'.($v % 25)),
                'first_path' => '/', 'last_path' => '/', 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    private function picture(string $path, int $width, int $height, int $seed): string
    {
        $image = imagecreatetruecolor($width, $height);
        $hue = ($seed * 29) % 60;
        foreach (range(0, $height - 1) as $y) {
            $t = $y / $height;
            imageline($image, 0, $y, $width, $y, imagecolorallocate($image, (int) (10 + $hue * (1 - $t)), (int) (30 + 90 * (1 - $t)), (int) (70 + 160 * (1 - $t))));
        }
        $light = imagecolorallocatealpha($image, 255, 255, 255, 100);
        foreach (range(1, 5) as $i) {
            $size = (int) (min($width, $height) * (0.2 + (($seed * $i) % 5) / 10));
            imagefilledellipse($image, ($seed * $i * 131) % $width, ($seed * $i * 197) % $height, $size, $size, $light);
        }
        imagestring($image, 5, 16, $height - 30, 'CONTOH', imagecolorallocate($image, 255, 255, 255));

        ob_start();
        imagejpeg($image, null, 80);
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }
}
