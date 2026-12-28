<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\FaviconGenerator;
use ElePHPant\Favicon\GenerationOptions;
use Exception;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;

class DirectiveTest extends TestCase
{
    public function test_writes_the_tags(): void
    {
        $this->make();

        $html = Blade::render('@favicon');

        $this->assertStringContainsString('<link rel="icon" href="'.$this->url('favicon.ico').'" sizes="32x32">', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon" href="'.$this->url('apple-touch-icon.png').'">', $html);
        $this->assertStringContainsString('<link rel="manifest" href="'.$this->url('manifest.webmanifest').'">', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="#112233">', $html);
        $this->assertStringNotContainsString('icon.svg', $html);
    }

    public function test_links_the_svg_only_when_the_manifest_lists_it(): void
    {
        file_put_contents($svg = $this->workPath.'/logo.svg', '<svg/>');
        $this->make(svg: $svg);

        $this->assertStringContainsString('<link rel="icon" href="'.$this->url('icon.svg').'" type="image/svg+xml">', Blade::render('@favicon'));

        $this->make(force: true);

        $this->assertStringNotContainsString('icon.svg', Blade::render('@favicon'));
    }

    public function test_respects_the_subfolder_and_the_asset_url(): void
    {
        config()->set('favicon.path', 'img/icons');
        $this->make(folder: 'img/icons');
        URL::useAssetOrigin('https://cdn.example.com');

        $this->assertStringContainsString('href="https://cdn.example.com/img/icons/favicon.ico?v=', Blade::render('@favicon'));
    }

    public function test_escapes_values(): void
    {
        config()->set('favicon.path', 'a"b');
        $this->make(folder: 'a"b');

        $html = Blade::render('@favicon');

        $this->assertStringNotContainsString('a"b', $html);
        $this->assertStringContainsString('a&quot;b', $html);
    }

    public function test_does_not_link_a_deleted_file(): void
    {
        $this->make();
        unlink($this->publicPath.'/apple-touch-icon.png');

        $this->assertStringNotContainsString('apple-touch-icon', Blade::render('@favicon'));
    }

    public function test_an_unreadable_manifest_does_not_break_the_page(): void
    {
        $this->make();
        chmod($this->publicPath.'/manifest.webmanifest', 0000);
        config()->set('app.debug', false);

        $this->assertSame('', trim(Blade::render('@favicon')));
    }

    public function test_without_files_throws_in_debug(): void
    {
        config()->set('app.debug', true);

        try {
            Blade::render('@favicon');
            $this->fail('Expected an exception.');
        } catch (Exception $e) {
            $this->assertStringContainsString('favicon:generate', $e->getMessage());
        }
    }

    public function test_without_files_is_silent_outside_debug(): void
    {
        config()->set('app.debug', false);

        $this->assertSame('', trim(Blade::render('@favicon')));
    }

    private function make(?string $svg = null, bool $force = false, string $folder = ''): void
    {
        (new FaviconGenerator)->generate(new GenerationOptions(
            source: $this->makeImage(600, 600),
            svg: $svg,
            directory: FaviconGenerator::directory($folder),
            name: 'App',
            shortName: 'App',
            theme: Color::fromHex('#123'),
            background: Color::fromHex('#fff'),
            force: $force,
        ));
    }

    private function url(string $file): string
    {
        return asset($file).'?v='.substr((string) hash_file('xxh64', $this->publicPath.'/'.$file), 0, 8);
    }
}
