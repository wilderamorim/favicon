<?php

namespace ElePHPant\Favicon;

use ElePHPant\Favicon\Exceptions\FaviconException;

final readonly class Color
{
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

        return new self(
            (int) hexdec(substr($digits, 0, 2)),
            (int) hexdec(substr($digits, 2, 2)),
            (int) hexdec(substr($digits, 4, 2)),
        );
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->r, $this->g, $this->b);
    }
}
