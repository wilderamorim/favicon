<?php

namespace ElePHPant\Favicon;

final class IcoEncoder
{
    /**
     * A single square PNG inside an ICO container (supported since Windows Vista).
     */
    public static function encode(string $png, int $size): string
    {
        return pack('vvv', 0, 1, 1)
            .pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), 22)
            .$png;
    }
}
