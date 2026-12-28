<?php

namespace ElePHPant\Favicon\Console;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\Exceptions\FaviconException;
use ElePHPant\Favicon\FaviconGenerator;
use ElePHPant\Favicon\GenerationOptions;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;

final class GenerateCommand extends Command
{
    protected $signature = 'favicon:generate
        {source? : PNG or JPG, 512px or more (default: config favicon.source)}
        {--svg= : Ready-made SVG to copy as icon.svg}
        {--force : Overwrite existing files}';

    protected $description = 'Generate the favicon set and the web manifest into public/';

    public function handle(FaviconGenerator $generator, Repository $config): int
    {
        try {
            $name = $this->text($config->get('favicon.name')) ?? $this->text($config->get('app.name')) ?? '';
            $svg = $this->text($this->option('svg')) ?? $this->text($config->get('favicon.svg'));
            $directory = FaviconGenerator::directory($this->text($config->get('favicon.path')) ?? '');

            $result = $generator->generate(new GenerationOptions(
                source: $this->absolute($this->text($this->argument('source')) ?? $this->text($config->get('favicon.source')) ?? ''),
                svg: $svg === null ? null : $this->absolute($svg),
                directory: $directory,
                name: $name,
                shortName: $this->text($config->get('favicon.short_name')) ?? $name,
                theme: Color::fromHex($this->text($config->get('favicon.theme_color')) ?? ''),
                background: Color::fromHex($this->text($config->get('favicon.background_color')) ?? ''),
                force: (bool) $this->option('force'),
            ));
        } catch (FaviconException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line("Generated in {$directory}:");

        foreach ($result->written as $file) {
            $this->line("  {$file}");
        }

        if ($result->staleSvg) {
            $this->components->warn('An old icon.svg is still there. It is no longer referenced; delete it if you do not need it.');
        }

        $this->line('Add @favicon inside <head> and commit the files.');

        return self::SUCCESS;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private function absolute(string $path): string
    {
        return str_starts_with($path, '/') || preg_match('/\A[A-Za-z]:[\\\\\/]/', $path) === 1
            ? $path
            : $this->laravel->basePath($path);
    }
}
