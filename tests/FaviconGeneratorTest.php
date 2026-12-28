<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\Exceptions\FaviconException;
use ElePHPant\Favicon\FaviconGenerator;
use ElePHPant\Favicon\GenerationOptions;
use PHPUnit\Framework\Attributes\DataProvider;

class FaviconGeneratorTest extends TestCase
{
    public function test_writes_every_file_with_its_size(): void
    {
        $result = (new FaviconGenerator)->generate($this->settings());

        $this->assertSame(
            ['favicon.ico', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png', 'icon-mask.png', 'manifest.webmanifest'],
            $result->written,
        );
        $this->assertFalse($result->staleSvg);

        foreach (['apple-touch-icon.png' => 180, 'icon-192.png' => 192, 'icon-512.png' => 512, 'icon-mask.png' => 512] as $file => $size) {
            $info = getimagesize($this->publicPath.'/'.$file);
            $this->assertNotFalse($info);
            $this->assertSame([$size, $size], [$info[0], $info[1]], $file);
        }

        $this->assertSame(pack('vvv', 0, 1, 1), substr($this->read('favicon.ico'), 0, 6));

        // The logo takes 140px of the Apple icon and 288px of the maskable one.
        $this->assertSame([0xFFFFFF, 0xFF0000], [$this->pixel('apple-touch-icon.png', 19, 90), $this->pixel('apple-touch-icon.png', 20, 90)]);
        $this->assertSame([0xFFFFFF, 0xFF0000], [$this->pixel('icon-mask.png', 111, 256), $this->pixel('icon-mask.png', 112, 256)]);
        $this->assertSame(0xFF0000, $this->pixel('icon-192.png', 0, 0));
    }

    public function test_writes_the_manifest(): void
    {
        (new FaviconGenerator)->generate($this->settings());

        $manifest = json_decode($this->read('manifest.webmanifest'), true);
        $version = fn (string $file): string => substr((string) hash_file('xxh64', $this->publicPath.'/'.$file), 0, 8);

        $this->assertSame([
            'name' => 'My App',
            'short_name' => 'App',
            'icons' => [
                ['src' => 'icon-192.png?v='.$version('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => 'icon-512.png?v='.$version('icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => 'icon-mask.png?v='.$version('icon-mask.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'theme_color' => '#112233',
            'background_color' => '#ffffff',
        ], $manifest);
    }

    public function test_svg_is_copied_and_listed(): void
    {
        file_put_contents($svg = $this->workPath.'/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $result = (new FaviconGenerator)->generate($this->settings(svg: $svg));

        $this->assertContains('icon.svg', $result->written);
        $this->assertFileEquals($svg, $this->publicPath.'/icon.svg');
        $this->assertStringContainsString('"sizes": "any"', $this->read('manifest.webmanifest'));
        $this->assertStringContainsString('image/svg+xml', $this->read('manifest.webmanifest'));
    }

    public function test_rejects_a_file_that_is_not_svg(): void
    {
        $this->expectException(FaviconException::class);

        (new FaviconGenerator)->generate($this->settings(svg: $this->makeImage(10, 10)));
    }

    public function test_checks_the_svg_root_element(): void
    {
        file_put_contents($prefixed = $this->workPath.'/prefixed.svg', '<?xml version="1.0"?><s:svg xmlns:s="http://www.w3.org/2000/svg"/>');
        $this->assertContains('icon.svg', (new FaviconGenerator)->generate($this->settings(svg: $prefixed))->written);

        foreach (['<svg', '<html><svg/></html>', '<s:svg xmlns:s="urn:not-svg"/>', ''] as $invalid) {
            file_put_contents($file = $this->workPath.'/invalid.svg', $invalid);

            try {
                (new FaviconGenerator)->generate($this->settings(svg: $file, force: true));
                $this->fail("Accepted: {$invalid}");
            } catch (FaviconException $e) {
                $this->assertStringContainsString('Not an SVG file', $e->getMessage());
            }
        }
    }

    public function test_refuses_to_overwrite_without_force(): void
    {
        file_put_contents($this->publicPath.'/icon-192.png', 'mine');

        try {
            (new FaviconGenerator)->generate($this->settings());
            $this->fail('Expected a refusal.');
        } catch (FaviconException $e) {
            $this->assertStringContainsString('icon-192.png', $e->getMessage());
            $this->assertStringContainsString('--force', $e->getMessage());
        }

        $this->assertSame('mine', $this->read('icon-192.png'));
        $this->assertFileDoesNotExist($this->publicPath.'/favicon.ico');

        (new FaviconGenerator)->generate($this->settings(force: true));
        $this->assertNotSame('mine', $this->read('icon-192.png'));
    }

    public function test_overwrites_an_empty_file(): void
    {
        touch($this->publicPath.'/favicon.ico');

        (new FaviconGenerator)->generate($this->settings());

        $this->assertNotSame('', $this->read('favicon.ico'));
    }

    public function test_leftover_svg_is_kept_and_reported(): void
    {
        file_put_contents($this->publicPath.'/icon.svg', '<svg/>');

        $result = (new FaviconGenerator)->generate($this->settings());

        $this->assertTrue($result->staleSvg);
        $this->assertSame('<svg/>', $this->read('icon.svg'));
        $this->assertStringNotContainsString('icon.svg', $this->read('manifest.webmanifest'));
    }

    public function test_resolves_a_subfolder_inside_public(): void
    {
        $this->assertSame($this->publicPath, FaviconGenerator::directory(''));
        $this->assertSame($this->publicPath.'/img/icons', FaviconGenerator::directory('img/icons/'));
    }

    #[DataProvider('escaping')]
    public function test_rejects_a_path_outside_public(string $path): void
    {
        $this->expectException(FaviconException::class);

        FaviconGenerator::directory($path);
    }

    /**
     * @return list<array{string}>
     */
    public static function escaping(): array
    {
        return [['../x'], ['/etc'], ['a/../../b'], ['a\\..\\b'], ["a\0b"]];
    }

    public function test_unwritable_directory_fails_before_writing(): void
    {
        chmod($this->publicPath, 0555);

        try {
            (new FaviconGenerator)->generate($this->settings());
            $this->fail('Expected a failure.');
        } catch (FaviconException $e) {
            $this->assertStringContainsString('not writable', $e->getMessage());
            $this->assertSame(['.', '..'], scandir($this->publicPath));
        } finally {
            chmod($this->publicPath, 0755);
        }
    }

    private function settings(?string $svg = null, bool $force = false): GenerationOptions
    {
        return new GenerationOptions(
            source: $this->makeImage(600, 600),
            svg: $svg,
            directory: $this->publicPath,
            name: 'My App',
            shortName: 'App',
            theme: Color::fromHex('#123'),
            background: Color::fromHex('#fff'),
            force: $force,
        );
    }

    private function read(string $file): string
    {
        return (string) file_get_contents($this->publicPath.'/'.$file);
    }

    private function pixel(string $file, int $x, int $y): int
    {
        $image = imagecreatefrompng($this->publicPath.'/'.$file);
        $this->assertNotFalse($image);

        return (int) imagecolorat($image, $x, $y) & 0xFFFFFF;
    }
}
