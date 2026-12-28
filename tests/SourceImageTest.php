<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\Exceptions\FaviconException;
use ElePHPant\Favicon\SourceImage;
use GdImage;

class SourceImageTest extends TestCase
{
    public function test_rejects_missing_file(): void
    {
        $this->expectExceptionObject(new FaviconException('Source image not found: /nope.png'));

        SourceImage::fromFile('/nope.png');
    }

    public function test_rejects_other_types_small_and_huge_images(): void
    {
        $cases = [
            'PNG or JPG' => $this->makeImage(600, 600, 'gif'),
            'at least 512' => $this->makeImage(511, 511),
            'at most 8000' => $this->makeImage(8001, 100),
        ];

        foreach ($cases as $message => $file) {
            try {
                SourceImage::fromFile($file);
                $this->fail("Expected: {$message}");
            } catch (FaviconException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_accepts_a_wide_image_with_a_512_side(): void
    {
        SourceImage::fromFile($this->makeImage(512, 200));

        $this->addToAssertionCount(1);
    }

    public function test_non_square_is_fitted_not_cropped(): void
    {
        $out = $this->decode(SourceImage::fromFile($this->makeImage(1000, 500))->render(192, 192, null));

        $this->assertSame(0, $this->alpha($out, 0, 96));
        $this->assertSame(0, $this->alpha($out, 191, 96));
        $this->assertSame(0, $this->alpha($out, 96, 48));
        $this->assertSame(0, $this->alpha($out, 96, 143));
        $this->assertSame(127, $this->alpha($out, 96, 47));
        $this->assertSame(127, $this->alpha($out, 96, 144));
    }

    public function test_box_is_centred_on_the_background(): void
    {
        $out = $this->decode(SourceImage::fromFile($this->makeImage(600, 600))->render(512, 288, Color::fromHex('#fff')));

        $this->assertSame(0xFFFFFF, $this->rgb($out, 0, 0));
        $this->assertSame(0xFFFFFF, $this->rgb($out, 111, 256));
        $this->assertSame(0xFF0000, $this->rgb($out, 112, 256));
        $this->assertSame(0xFF0000, $this->rgb($out, 399, 256));
        $this->assertSame(0xFFFFFF, $this->rgb($out, 400, 256));
    }

    public function test_palette_png_keeps_transparency(): void
    {
        $image = imagecreate(600, 600);
        $clear = (int) imagecolorallocate($image, 0, 255, 0);
        imagecolortransparent($image, $clear);
        imagefilledrectangle($image, 300, 0, 599, 599, (int) imagecolorallocate($image, 0, 0, 255));
        imagepng($image, $file = $this->workPath.'/palette.png');

        $out = $this->decode(SourceImage::fromFile($file)->render(192, 192, null));

        $this->assertSame(127, $this->alpha($out, 10, 96));
        $this->assertSame(0x0000FF, $this->rgb($out, 180, 96));
    }

    public function test_jpeg_exif_orientation_is_applied(): void
    {
        // Left half red, right half blue; orientation 6 means "rotate 90 degrees clockwise to display".
        $image = imagecreatetruecolor(600, 600);
        imagefilledrectangle($image, 0, 0, 299, 599, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 300, 0, 599, 599, (int) imagecolorallocate($image, 0, 0, 255));
        imagejpeg($image, $file = $this->workPath.'/rotated.jpg', 100);

        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('V', 0);
        $app1 = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff;
        $jpeg = (string) file_get_contents($file);
        file_put_contents($file, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

        $out = $this->decode(SourceImage::fromFile($file)->render(192, 192, null));

        $this->assertGreaterThan(200, $this->rgb($out, 96, 20) >> 16, 'top is red');
        $this->assertGreaterThan(200, $this->rgb($out, 96, 170) & 0xFF, 'bottom is blue');
    }

    private function decode(string $png): GdImage
    {
        $image = imagecreatefromstring($png);
        $this->assertNotFalse($image);

        return $image;
    }

    private function alpha(GdImage $image, int $x, int $y): int
    {
        return ((int) imagecolorat($image, $x, $y) >> 24) & 0x7F;
    }

    private function rgb(GdImage $image, int $x, int $y): int
    {
        return (int) imagecolorat($image, $x, $y) & 0xFFFFFF;
    }
}
