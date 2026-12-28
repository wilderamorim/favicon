<?php

namespace ElePHPant\Favicon;

final readonly class GenerationOptions
{
    public function __construct(
        public string $source,
        public ?string $svg,
        public string $directory,
        public string $name,
        public string $shortName,
        public Color $theme,
        public Color $background,
        public bool $force,
    ) {}
}
