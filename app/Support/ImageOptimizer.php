<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Optimasi gambar unggahan dengan GD: putar sesuai EXIF, perkecil ke lebar maksimum,
 * lalu kompres ulang. File hanya ditimpa bila hasilnya lebih kecil atau ukurannya berubah.
 * GIF (bisa animasi), SVG, dan ICO dibiarkan apa adanya. Tidak pernah melempar exception.
 */
class ImageOptimizer
{
    public const MAX_WIDTH = 2000;
    public const MAX_HEIGHT = 2000;
    public const JPEG_QUALITY = 82;
    public const WEBP_QUALITY = 80;

    /** Batas piksel agar GD tidak kehabisan memori pada gambar raksasa. */
    private const MAX_PIXELS = 40_000_000;

    /**
     * @param File|string $file hasil UploadedFile::move() atau path absolut
     * @return array{before:int, after:int, changed:bool}|null null bila dilewati
     */
    public static function optimize(File|string $file, int $maxWidth = self::MAX_WIDTH, int $maxHeight = self::MAX_HEIGHT, bool $dryRun = false): ?array
    {
        $path = $file instanceof File ? $file->getPathname() : $file;

        try {
            if (!extension_loaded('gd') || !is_file($path)) {
                return null;
            }

            $info = @getimagesize($path);
            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                return null;
            }
            [$width, $height, $type] = $info;
            if ($width * $height > self::MAX_PIXELS) {
                return null;
            }

            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
                IMAGETYPE_PNG => @imagecreatefrompng($path),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            };
            if (!$image) {
                return null;
            }

            $rotated = false;
            if ($type === IMAGETYPE_JPEG) {
                [$image, $rotated] = self::applyExifOrientation($image, $path);
                $width = imagesx($image);
                $height = imagesy($image);
            }

            $scale = min(1, $maxWidth / $width, $maxHeight / $height);
            $resized = $scale < 1;
            if ($resized) {
                $newW = max(1, (int) round($width * $scale));
                $newH = max(1, (int) round($height * $scale));
                $canvas = imagecreatetruecolor($newW, $newH);
                if ($type !== IMAGETYPE_JPEG) {
                    imagealphablending($canvas, false);
                    imagesavealpha($canvas, true);
                    imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
                }
                imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
                imagedestroy($image);
                $image = $canvas;
            } elseif ($type !== IMAGETYPE_JPEG) {
                imagesavealpha($image, true);
            }

            $tmp = $path . '.opt';
            $ok = match ($type) {
                IMAGETYPE_JPEG => (imageinterlace($image, true) || true) && imagejpeg($image, $tmp, self::JPEG_QUALITY),
                IMAGETYPE_PNG => imagepng($image, $tmp, 9),
                IMAGETYPE_WEBP => imagewebp($image, $tmp, self::WEBP_QUALITY),
            };
            imagedestroy($image);

            $before = (int) filesize($path);
            if (!$ok || !is_file($tmp)) {
                @unlink($tmp);

                return null;
            }

            $after = (int) filesize($tmp);
            // Ganti hanya bila lebih kecil, atau bila dimensi/orientasi berubah
            $changed = $after < $before || $resized || $rotated;
            if ($changed && !$dryRun) {
                rename($tmp, $path);
            } else {
                @unlink($tmp);
            }

            return ['before' => $before, 'after' => $changed ? $after : $before, 'changed' => $changed];
        } catch (\Throwable $e) {
            Log::warning('Optimasi gambar gagal', ['path' => $path, 'error' => $e->getMessage()]);
            if (isset($tmp)) {
                @unlink($tmp);
            }

            return null;
        }
    }

    /** @return array{0:\GdImage, 1:bool} */
    private static function applyExifOrientation(\GdImage $image, string $path): array
    {
        if (!function_exists('exif_read_data')) {
            return [$image, false];
        }
        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        $result = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };
        if (!$result) {
            return [$image, false];
        }
        imagedestroy($image);

        return [$result, true];
    }
}
