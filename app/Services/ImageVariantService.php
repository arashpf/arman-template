<?php
namespace App\Services;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Throwable;
/**
 * Responsive image variants with plain GD (no extra packages):
 * thumb 300w / medium 800w / large 1600w in the original format, plus a
 * WebP copy of each size when GD supports it. Never upscales. Any failure
 * (no GD, missing file, unsupported type) returns [] and the original
 * image keeps being served — safe fallback everywhere.
 *
 * Variants are stored next to the original:
 *   media/2026/12/photo.jpg -> media/2026/12/variants/photo-thumb.jpg
 * and recorded in media.variants:
 *   {"thumb":{"path":..,"url":..,"width":..,"height":..}, "thumb_webp":{...}, ...}
 */
class ImageVariantService
{
    public const SIZES = ['thumb' => 300, 'medium' => 800, 'large' => 1600];

    public static function supported(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }

    public static function webpSupported(): bool
    {
        return self::supported() && function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0;
    }

    /** Generate (or regenerate) variants for a media record. */
    public static function generate(Media $media): array
    {
        if (!self::supported() || !$media->isImage()) return [];
        try {
            $disk = Storage::disk($media->disk ?: 'public');
            if (!$disk->exists($media->path)) return [];
            $absolute = method_exists($disk, 'path') ? $disk->path($media->path) : null;
            if (!$absolute || !is_file($absolute)) return []; // non-local disk: skip

            $info = @getimagesize($absolute);
            if (!$info) return [];
            [$width, $height] = $info;
            $source = self::load($absolute, $info[2]);
            if (!$source) return [];

            $dir = trim(dirname($media->path), '.');
            $variantDir = ($dir !== '' && $dir !== '/' ? $dir.'/' : '').'variants';
            $base = pathinfo($media->path, PATHINFO_FILENAME);
            $ext = strtolower(pathinfo($media->path, PATHINFO_EXTENSION)) ?: 'jpg';

            $variants = [];
            foreach (self::SIZES as $name => $maxWidth) {
                if ($width <= $maxWidth && $name !== 'thumb') continue; // no upscale
                $targetWidth = min($width, $maxWidth);
                $targetHeight = max(1, (int) round($height * $targetWidth / $width));
                $resized = self::resize($source, $width, $height, $targetWidth, $targetHeight, $info[2]);

                $path = "{$variantDir}/{$base}-{$name}.{$ext}";
                if (self::save($resized, $disk->path($path), $info[2])) {
                    $variants[$name] = self::entry($disk, $path, $targetWidth, $targetHeight);
                }
                if (self::webpSupported() && $ext !== 'webp') {
                    $webpPath = "{$variantDir}/{$base}-{$name}.webp";
                    if (@imagewebp($resized, $disk->path($webpPath), 82)) {
                        $variants[$name.'_webp'] = self::entry($disk, $webpPath, $targetWidth, $targetHeight);
                    }
                }
                imagedestroy($resized);
            }
            imagedestroy($source);

            if ($variants !== []) {
                $media->forceFill(['variants' => $variants, 'width' => $width, 'height' => $height])->save();
            }
            return $variants;
        } catch (Throwable) {
            return [];
        }
    }

    public static function deleteVariants(Media $media): void
    {
        try {
            $disk = Storage::disk($media->disk ?: 'public');
            foreach ((array) $media->variants as $variant) {
                if (!empty($variant['path'])) $disk->delete($variant['path']);
            }
        } catch (Throwable) {
        }
    }

    private static function entry($disk, string $path, int $w, int $h): array
    {
        return ['path' => $path, 'url' => $disk->url($path), 'width' => $w, 'height' => $h];
    }

    private static function load(string $path, int $type): mixed
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        } ?: null;
    }

    private static function resize($source, int $w, int $h, int $tw, int $th, int $type): mixed
    {
        $canvas = imagecreatetruecolor($tw, $th);
        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefilledrectangle($canvas, 0, 0, $tw, $th, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $tw, $th, $w, $h);
        return $canvas;
    }

    private static function save($image, string $path, int $type): bool
    {
        $dir = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        return match ($type) {
            IMAGETYPE_JPEG => @imagejpeg($image, $path, 85),
            IMAGETYPE_PNG => @imagepng($image, $path, 6),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($image, $path, 82) : false,
            IMAGETYPE_GIF => @imagegif($image, $path),
            default => false,
        };
    }
}
