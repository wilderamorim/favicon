<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\Exceptions\FaviconException;
use ElePHPant\Favicon\SourceImage;
use GdImage;
use PHPUnit\Framework\Attributes\DataProvider;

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

    public function test_truecolor_png_with_a_transparent_color_stays_transparent(): void
    {
        $image = imagecreatetruecolor(600, 600);
        $green = (int) imagecolorallocate($image, 0, 255, 0);
        imagefill($image, 0, 0, $green);
        imagefilledrectangle($image, 300, 0, 599, 599, (int) imagecolorallocate($image, 0, 0, 255));
        imagecolortransparent($image, $green);
        imagepng($image, $file = $this->workPath.'/trns.png');

        $out = $this->decode(SourceImage::fromFile($file)->render(192, 192, null));

        $this->assertSame(127, $this->alpha($out, 10, 96));
        $this->assertSame(0x0000FF, $this->rgb($out, 180, 96));
    }

    public function test_an_image_too_big_for_the_memory_limit_is_refused(): void
    {
        $limit = (string) ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        $file = $this->makeImage(4000, 4000);
        ini_set('memory_limit', (string) (memory_get_usage(true) + 40 * 1024 * 1024));

        try {
            SourceImage::fromFile($file);
            $this->fail('Expected a refusal.');
        } catch (FaviconException $e) {
            $this->assertStringContainsString('memory_limit', $e->getMessage());
            $this->assertStringContainsString('4000x4000', $e->getMessage());
        } finally {
            ini_set('memory_limit', $limit);
        }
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

    /**
     * Stored quadrants: red, green on top; blue, black below. The expected pair is what a viewer
     * following the EXIF tag shows at the top left and top right.
     */
    #[DataProvider('orientations')]
    public function test_every_exif_orientation_is_applied(int $orientation, string $byteOrder, int $topLeft, int $topRight): void
    {
        $image = imagecreatetruecolor(600, 600);
        imagefilledrectangle($image, 0, 0, 299, 299, 0xFF0000);
        imagefilledrectangle($image, 300, 0, 599, 299, 0x00FF00);
        imagefilledrectangle($image, 0, 300, 299, 599, 0x0000FF);
        imagefilledrectangle($image, 300, 300, 599, 599, 0x000000);
        imagejpeg($image, $file = $this->workPath.'/quadrants.jpg', 100);

        [$short, $long] = $byteOrder === 'II' ? ['v', 'V'] : ['n', 'N'];
        $tiff = $byteOrder.pack($short, 42).pack($long, 8).pack($short, 1)
            .pack($short.$short.$long.$short.$short, 0x0112, 3, 1, $orientation, 0).pack($long, 0);
        $jpeg = (string) file_get_contents($file);
        file_put_contents($file, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff.substr($jpeg, 2));

        $out = $this->decode(SourceImage::fromFile($file)->render(192, 192, null));

        $this->assertColorNear($topLeft, $this->rgb($out, 40, 40));
        $this->assertColorNear($topRight, $this->rgb($out, 150, 40));
    }

    /**
     * @return iterable<string, array{int, string, int, int}>
     */
    public static function orientations(): iterable
    {
        [$red, $green, $blue, $black] = [0xFF0000, 0x00FF00, 0x0000FF, 0x000000];
        $expected = [
            1 => [$red, $green], 2 => [$green, $red], 3 => [$black, $blue], 4 => [$blue, $black],
            5 => [$red, $blue], 6 => [$blue, $red], 7 => [$black, $green], 8 => [$green, $black],
        ];

        foreach ($expected as $orientation => [$left, $right]) {
            yield "orientation {$orientation}" => [$orientation, 'II', $left, $right];
        }

        yield 'big endian' => [6, 'MM', $blue, $red];
    }

    private function assertColorNear(int $expected, int $actual): void
    {
        foreach ([16, 8, 0] as $shift) {
            $this->assertEqualsWithDelta(($expected >> $shift) & 0xFF, ($actual >> $shift) & 0xFF, 40);
        }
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
