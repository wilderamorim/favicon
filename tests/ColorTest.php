<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\Color;
use ElePHPant\Favicon\Exceptions\FaviconException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColorTest extends TestCase
{
    public function test_accepts_short_and_long_hex(): void
    {
        $this->assertSame('#ffaa00', Color::fromHex('#FA0')->hex());
        $this->assertSame(255, Color::fromHex('#ffaa00')->r);
        $this->assertSame(170, Color::fromHex('#ffaa00')->g);
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_colors(string $value): void
    {
        $this->expectException(FaviconException::class);

        Color::fromHex($value);
    }

    /**
     * @return list<array{string}>
     */
    public static function invalid(): array
    {
        return [['red'], ['#12'], ['#gggggg'], ['"><script>'], ["#fff\n"], ['']];
    }
}
