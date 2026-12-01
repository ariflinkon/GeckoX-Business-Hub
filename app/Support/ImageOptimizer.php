<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Throwable;

/**
 * Uploaded photos and screenshots are made web-ready once, at upload: scaled down to a sensible
 * width and saved as WebP (usually 60–80% smaller than JPG/PNG). SVG and GIF are left as they are.
 */
class ImageOptimizer
{
    public static function optimize(Filesystem $disk, string $path, int $maxWidth = 2000, int $quality = 82): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! function_exists('imagewebp') || ! method_exists($disk, 'path')) {
            return $path;
        }
        try {
            $file = $disk->path($path);
            $img = match ($ext) {
                'png' => @imagecreatefrompng($file),
                'webp' => @imagecreatefromwebp($file),
                default => @imagecreatefromjpeg($file),
            };
            if (! $img) {
                return $path;
            }
            if ($ext === 'jpg' || $ext === 'jpeg') {
                $img = static::orient($img, $file);
            }
            $w = imagesx($img);
            if ($w > $maxWidth) {
                $scaled = imagescale($img, $maxWidth, -1, IMG_BICUBIC);
                imagedestroy($img);
                $img = $scaled;
            } elseif ($ext === 'webp') {
                imagedestroy($img);

                return $path; // already WebP and small enough
            }
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);

            $newPath = preg_replace('/\.(jpe?g|png|webp)$/i', '.webp', $path);
            $tmp = $file.'.tmp.webp';
            imagewebp($img, $tmp, $quality);
            imagedestroy($img);

            // Keep the original if WebP turned out bigger (rare: tiny flat PNGs) and no resize happened.
            if ($w <= $maxWidth && filesize($tmp) >= filesize($file)) {
                @unlink($tmp);

                return $path;
            }
            rename($tmp, $disk->path($newPath));
            if ($newPath !== $path) {
                $disk->delete($path);
            }

            return $newPath;
        } catch (Throwable $e) {
            report($e);

            return $path;
        }
    }

    /** Phone photos store rotation in EXIF; apply it so the picture is upright. */
    protected static function orient($img, string $file)
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;

        return $angle ? imagerotate($img, $angle, 0) : $img;
    }
}
