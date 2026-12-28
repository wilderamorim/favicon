<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\FaviconServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected string $workPath;

    protected string $publicPath;

    protected function setUp(): void
    {
        $this->workPath = sys_get_temp_dir().'/favicon-'.bin2hex(random_bytes(6));
        $this->publicPath = $this->workPath.'/public';
        mkdir($this->publicPath, 0755, true);

        parent::setUp();

        $this->app?->usePublicPath($this->publicPath);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        (new Filesystem)->deleteDirectory($this->workPath);
    }

    protected function defineEnvironment($app): void
    {
        // Each test compiles its own views, so no stale compiled template survives a run.
        mkdir($this->workPath.'/views', 0755, true);
        $app['config']->set('view.compiled', $this->workPath.'/views');
    }

    protected function getPackageProviders($app): array
    {
        return [FaviconServiceProvider::class];
    }

    /**
     * Solid red image with a transparent-capable canvas.
     *
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    protected function makeImage(int $width, int $height, string $type = 'png'): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 0, 0));
        $file = $this->workPath.'/'.bin2hex(random_bytes(4)).'.'.$type;

        match ($type) {
            'jpg' => imagejpeg($image, $file, 95),
            'gif' => imagegif($image, $file),
            default => imagepng($image, $file),
        };

        return $file;
    }
}
