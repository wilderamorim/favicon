<?php

namespace ElePHPant\Favicon;

use ElePHPant\Favicon\Exceptions\FaviconException;

final readonly class Color
{
    /**
     * @param  int<0, 255>  $r
     * @param  int<0, 255>  $g
     * @param  int<0, 255>  $b
     */
    private function __construct(public int $r, public int $g, public int $b) {}

    public static function fromHex(string $hex): self
    {
        if (preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{6})\z/i', $hex) !== 1) {
            throw new FaviconException("Invalid color \"{$hex}\". Use #rgb or #rrggbb.");
        }

        $digits = substr($hex, 1);

        if (strlen($digits) === 3) {
            $digits = $digits[0].$digits[0].$digits[1].$digits[1].$digits[2].$digits[2];
        }

        $channel = static fn (int $at): int => max(0, min(255, (int) hexdec(substr($digits, $at, 2))));

        return new self($channel(0), $channel(2), $channel(4));
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->r, $this->g, $this->b);
    }
}
