<?php

namespace ElePHPant\Favicon;

final readonly class GenerationResult
{
    /**
     * @param  list<string>  $written  File names, relative to the output folder.
     * @param  bool  $staleSvg  An icon.svg from before is there and is no longer referenced.
     */
    public function __construct(
        public array $written,
        public bool $staleSvg,
    ) {}
}
