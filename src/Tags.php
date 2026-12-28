<?php

namespace ElePHPant\Favicon;

use ElePHPant\Favicon\Exceptions\FaviconException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Routing\UrlGenerator;

final class Tags
{
    public function __construct(
        private readonly Repository $config,
        private readonly UrlGenerator $url,
    ) {}

    /**
     * The tags for <head>, built from what favicon:generate wrote.
     */
    public function render(): string
    {
        $path = $this->config->get('favicon.path');
        $path = is_string($path) ? $path : '';
        $directory = FaviconGenerator::directory($path);
        $manifest = $this->read($directory.'/'.FaviconGenerator::MANIFEST);

        if ($manifest === null) {
            if ($this->config->get('app.debug')) {
                throw new FaviconException('No favicon files found. Run: php artisan favicon:generate');
            }

            return '';
        }

        $data = json_decode($manifest, true);
        $data = is_array($data) ? $data : [];
        $prefix = trim($path, '/') === '' ? '' : trim($path, '/').'/';

        $link = function (string $rel, string $file, string $extra = '') use ($directory, $prefix): ?string {
            $contents = $this->read($directory.'/'.$file);

            if ($contents === null) {
                return null;
            }

            $href = $this->url->asset($prefix.$file).'?v='.FaviconGenerator::version($contents);

            return sprintf('<link rel="%s" href="%s"%s>', $rel, e($href), $extra);
        };

        $theme = $data['theme_color'] ?? null;

        return implode("\n", array_filter([
            $link('icon', 'favicon.ico', ' sizes="32x32"'),
            $this->listsSvg($data) ? $link('icon', FaviconGenerator::SVG, ' type="image/svg+xml"') : null,
            $link('apple-touch-icon', 'apple-touch-icon.png'),
            $link('manifest', FaviconGenerator::MANIFEST),
            is_string($theme) ? sprintf('<meta name="theme-color" content="%s">', e($theme)) : null,
        ]))."\n";
    }

    /**
     * @param  array<mixed>  $manifest
     */
    private function listsSvg(array $manifest): bool
    {
        $icons = $manifest['icons'] ?? null;

        foreach (is_array($icons) ? $icons : [] as $icon) {
            if (is_array($icon) && ($icon['type'] ?? null) === 'image/svg+xml') {
                return true;
            }
        }

        return false;
    }

    private function read(string $file): ?string
    {
        $contents = is_file($file) ? @file_get_contents($file) : false;

        return $contents === false ? null : $contents;
    }
}
