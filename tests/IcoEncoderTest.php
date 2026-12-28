<?php

namespace ElePHPant\Favicon\Tests;

use ElePHPant\Favicon\IcoEncoder;
use PHPUnit\Framework\TestCase;

class IcoEncoderTest extends TestCase
{
    public function test_wraps_a_png_in_an_ico_container(): void
    {
        $png = "\x89PNG-payload";
        $ico = IcoEncoder::encode($png, 32);

        $this->assertSame(pack('vvv', 0, 1, 1), substr($ico, 0, 6));
        $this->assertSame(
            ['width' => 32, 'height' => 32, 'colors' => 0, 'reserved' => 0, 'planes' => 1, 'bpp' => 32, 'size' => strlen($png), 'offset' => 22],
            unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbpp/Vsize/Voffset', substr($ico, 6, 16)),
        );
        $this->assertSame($png, substr($ico, 22));
    }
}
