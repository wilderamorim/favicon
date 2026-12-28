<?php

namespace ElePHPant\Favicon;

use ElePHPant\Favicon\Exceptions\FaviconException;
use GdImage;

final class SourceImage
{
    private const MIN_SIDE = 512;

    private const MAX_SIDE = 8000;

    private function __construct(private readonly GdImage $image) {}

    public static function fromFile(string $file): self
    {
        if (! is_file($file) || ! is_readable($file)) {
            throw new FaviconException("Source image not found: {$file}");
        }

        // Read the header only, so a huge image is refused before it is decoded.
        $info = @getimagesize($file);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new FaviconException("The source image must be a PNG or JPG: {$file}");
        }

        [$width, $height] = $info;

        if (max($width, $height) < self::MIN_SIDE) {
            throw new FaviconException(sprintf('The source image must be at least %dpx on its larger side, got %dx%d.', self::MIN_SIDE, $width, $height));
        }

        if (max($width, $height) > self::MAX_SIDE) {
            throw new FaviconException(sprintf('The source image must be at most %dpx per side, got %dx%d.', self::MAX_SIDE, $width, $height));
        }

        // libgd holds the raw PNG rows (up to 4 bytes per pixel) while it builds the image.
        self::ensureMemory($width, $height, $info[2] === IMAGETYPE_PNG ? 9 : 5);

        $image = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);

        if ($image === false) {
            throw new FaviconException("The source image is corrupted: {$file}");
        }

        if (! imageistruecolor($image)) {
            self::ensureMemory($width, $height);
            imagepalettetotruecolor($image);
        } elseif (imagecolortransparent($image) >= 0) {
            $image = self::applyTransparentColor($image, $width, $height);
        }

        imagesavealpha($image, true);

        return new self($info[2] === IMAGETYPE_JPEG ? self::orient($image, $file) : $image);
    }

    /**
     * PNG bytes of a square canvas with the whole image fitted inside a centred box.
     */
    public function render(int $canvas, int $box, ?Color $background): string
    {
        $target = imagecreatetruecolor(max(1, $canvas), max(1, $canvas));

        imagealphablending($target, false);
        $fill = $background === null
            ? imagecolorallocatealpha($target, 0, 0, 0, 127)
            : imagecolorallocate($target, $background->r, $background->g, $background->b);
        imagefill($target, 0, 0, (int) $fill);
        // Blend over an opaque background; copy the alpha channel on a transparent one.
        imagealphablending($target, $background !== null);
        imagesavealpha($target, true);

        $sourceWidth = imagesx($this->image);
        $sourceHeight = imagesy($this->image);
        $scale = $box / max($sourceWidth, $sourceHeight);
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));

        imagecopyresampled(
            $target,
            $this->image,
            intdiv($canvas - $width, 2),
            intdiv($canvas - $height, 2),
            0,
            0,
            $width,
            $height,
            $sourceWidth,
            $sourceHeight,
        );

        ob_start();
        imagepng($target, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * GD ignores the EXIF orientation that phone cameras write.
     */
    private static function orient(GdImage $image, string $file): GdImage
    {
        // Counter-clockwise degrees, then an optional mirror, for each EXIF orientation.
        [$degrees, $mirror] = match (self::exifOrientation($file)) {
            2 => [0, IMG_FLIP_HORIZONTAL],
            3 => [180, null],
            4 => [0, IMG_FLIP_VERTICAL],
            5 => [270, IMG_FLIP_HORIZONTAL],
            6 => [270, null],
            7 => [90, IMG_FLIP_HORIZONTAL],
            8 => [90, null],
            default => [0, null],
        };

        if ($degrees !== 0) {
            self::ensureMemory(imagesx($image), imagesy($image));
            $rotated = imagerotate($image, $degrees, 0);
            $image = $rotated === false ? $image : $rotated;
        }

        if ($mirror !== null) {
            imageflip($image, $mirror);
        }

        return $image;
    }

    /**
     * A truecolor PNG may mark one color as transparent (tRNS). Resampling ignores that
     * mark, so it has to become real alpha first.
     */
    private static function applyTransparentColor(GdImage $image, int $width, int $height): GdImage
    {
        self::ensureMemory($width, $height);
        $target = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($target, false);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopy($target, $image, 0, 0, 0, 0, $width, $height);

        return $target;
    }

    /**
     * GD dies with a fatal error when it runs out of memory, so check before allocating.
     */
    private static function ensureMemory(int $width, int $height, int $bytesPerPixel = 5): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit <= 0) {
            return;
        }

        // Plus room to resample and encode the icons.
        $needed = $width * $height * $bytesPerPixel + 24 * 1024 * 1024;

        if ($needed > $limit - memory_get_usage(true)) {
            throw new FaviconException(sprintf(
                'Not enough memory for a %dx%d image. Use a smaller source or raise the limit: php -d memory_limit=512M artisan favicon:generate',
                $width,
                $height,
            ));
        }
    }

    /**
     * Reads tag 0x0112 from the APP1 segment, so ext-exif is not required.
     */
    private static function exifOrientation(string $file): int
    {
        $head = (string) file_get_contents($file, false, null, 0, 131072);
        $start = strpos($head, "Exif\0\0");

        if ($start === false) {
            return 1;
        }

        $tiff = substr($head, $start + 6);
        $little = str_starts_with($tiff, 'II');
        $short = static fn (int $at): int => strlen($tiff) >= $at + 2 ? self::integer($little ? 'v' : 'n', substr($tiff, $at, 2)) : 0;
        $directory = strlen($tiff) >= 8 ? self::integer($little ? 'V' : 'N', substr($tiff, 4, 4)) : 0;

        for ($i = 0, $entries = $short($directory); $i < $entries; $i++) {
            $entry = $directory + 2 + $i * 12;

            if ($short($entry) === 0x0112) {
                return $short($entry + 8);
            }
        }

        return 1;
    }

    private static function integer(string $format, string $bytes): int
    {
        $value = unpack($format, $bytes);

        return $value !== false && is_int($value[1] ?? null) ? $value[1] : 0;
    }
}
