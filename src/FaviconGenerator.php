<?php

namespace ElePHPant\Favicon;

use DOMDocument;
use ElePHPant\Favicon\Exceptions\FaviconException;

final class FaviconGenerator
{
    public const MANIFEST = 'manifest.webmanifest';

    public const SVG = 'icon.svg';

    /**
     * Absolute output folder for a subfolder of public/.
     */
    public static function directory(string $path): string
    {
        if (str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, "\0") || in_array('..', explode('/', $path), true)) {
            throw new FaviconException("Invalid path \"{$path}\". Use a subfolder of public/, such as \"icons\".");
        }

        $path = trim($path, '/');

        return $path === '' ? public_path() : public_path($path);
    }

    public static function version(string $contents): string
    {
        return substr(hash('xxh64', $contents), 0, 8);
    }

    /**
     * Every check and every render happens before the first file is written.
     */
    public function generate(GenerationOptions $options): GenerationResult
    {
        $image = SourceImage::fromFile($options->source);
        $svg = $options->svg === null ? null : $this->readSvg($options->svg);

        $png = [
            'apple-touch-icon.png' => $image->render(180, 140, $options->background),
            'icon-192.png' => $image->render(192, 192, null),
            'icon-512.png' => $image->render(512, 512, null),
            'icon-mask.png' => $image->render(512, 288, $options->background),
        ];

        $files = ['favicon.ico' => IcoEncoder::encode($image->render(32, 32, null), 32)];

        if ($svg !== null) {
            $files[self::SVG] = $svg;
        }

        $files += $png;
        $files[self::MANIFEST] = $this->manifest($options, $files);

        $this->guard($options, array_keys($files));
        $this->write($options->directory, $files);

        return new GenerationResult(
            array_keys($files),
            $svg === null && is_file($options->directory.'/'.self::SVG),
        );
    }

    private function readSvg(string $file): string
    {
        $contents = is_file($file) ? (string) file_get_contents($file) : '';

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $valid = $contents !== '' && $document->loadXML($contents, LIBXML_NONET)
            && $document->documentElement?->localName === 'svg'
            && in_array($document->documentElement->namespaceURI, [null, 'http://www.w3.org/2000/svg'], true);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $valid) {
            throw new FaviconException("Not an SVG file: {$file}");
        }

        return $contents;
    }

    /**
     * @param  array<string, string>  $files
     */
    private function manifest(GenerationOptions $options, array $files): string
    {
        $icon = fn (string $file, string $sizes, string $type = 'image/png'): array => [
            'src' => $file.'?v='.self::version($files[$file]),
            'sizes' => $sizes,
            'type' => $type,
        ];

        $icons = [
            $icon('icon-192.png', '192x192'),
            $icon('icon-512.png', '512x512'),
            $icon('icon-mask.png', '512x512') + ['purpose' => 'maskable'],
        ];

        if (isset($files[self::SVG])) {
            $icons[] = $icon(self::SVG, 'any', 'image/svg+xml');
        }

        return json_encode([
            'name' => $options->name,
            'short_name' => $options->shortName,
            'icons' => $icons,
            'theme_color' => $options->theme->hex(),
            'background_color' => $options->background->hex(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * @param  list<string>  $names
     */
    private function guard(GenerationOptions $options, array $names): void
    {
        $directory = $options->directory;
        $parent = $directory;

        while (! file_exists($parent) && dirname($parent) !== $parent) {
            $parent = dirname($parent);
        }

        if (! is_dir($parent) || ! is_writable($parent)) {
            throw new FaviconException("The folder is not writable: {$parent}");
        }

        $taken = [];

        foreach ($names as $name) {
            $file = $directory.'/'.$name;

            if (! file_exists($file)) {
                continue;
            }

            if (is_dir($file) || ! is_writable($file)) {
                throw new FaviconException("The file is not writable: {$file}");
            }

            // A fresh Laravel app ships an empty favicon.ico.
            if (filesize($file) > 0) {
                $taken[] = $name;
            }
        }

        if ($taken !== [] && ! $options->force) {
            throw new FaviconException(sprintf('These files already exist in %s: %s. Use --force to overwrite them.', $directory, implode(', ', $taken)));
        }
    }

    /**
     * @param  array<string, string>  $files
     */
    private function write(string $directory, array $files): void
    {
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new FaviconException("Could not create the folder: {$directory}");
        }

        foreach ($files as $name => $contents) {
            if (@file_put_contents($directory.'/'.$name, $contents) !== strlen($contents)) {
                throw new FaviconException("Could not write the file: {$directory}/{$name}");
            }
        }
    }
}
