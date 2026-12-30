<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/** Mengecilkan unggahan menjadi WebP, sekaligus membuang data EXIF seperti lokasi GPS. */
class ImageOptimizer
{
    public const COVER = [1600, 82, 1_258_291];

    public const PREVIEW = [1800, 78, 1_677_721];

    /**
     * @param  array{int, int, int}  $limits  sisi terpanjang, kualitas WebP, ukuran file yang masih dibiarkan
     * @return string jalur file yang harus disimpan
     */
    public function optimize(string $path, array $limits): string
    {
        [$maxSide, $quality, $maxBytes] = $limits;
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return $path;
        }

        $file = $disk->path($path);
        $info = @getimagesize($file);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return $path;
        }

        [$width, $height] = $info;
        // Di atas 60 megapiksel, memorinya tidak cukup untuk diproses.
        if ((max($width, $height) <= $maxSide && filesize($file) <= $maxBytes) || $width * $height > 60_000_000) {
            return $path;
        }

        ini_set('memory_limit', '512M');
        $image = @imagecreatefromstring(file_get_contents($file));
        if (! $image) {
            return $path;
        }

        $image = $this->upright($image, $info[2] === IMAGETYPE_JPEG ? $file : null);
        $scale = min(1, $maxSide / max(imagesx($image), imagesy($image)));
        if ($scale < 1) {
            $image = imagescale($image, (int) round(imagesx($image) * $scale), (int) round(imagesy($image) * $scale));
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        $target = preg_replace('/\.[^.\/]+$/', '', $path).'-opt.webp';
        if (! imagewebp($image, $disk->path($target), $quality)) {
            return $path;
        }
        $disk->delete($path);

        return $target;
    }

    private function upright(\GdImage $image, ?string $jpeg): \GdImage
    {
        $orientation = $jpeg && function_exists('exif_read_data') ? (@exif_read_data($jpeg)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
