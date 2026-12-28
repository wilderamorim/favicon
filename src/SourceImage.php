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

        $image = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);

        if ($image === false) {
            throw new FaviconException("The source image is corrupted: {$file}");
        }

        imagepalettetotruecolor($image);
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
        $degrees = match (self::exifOrientation($file)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        $rotated = $degrees === 0 ? $image : imagerotate($image, $degrees, 0);

        return $rotated === false ? $image : $rotated;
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
