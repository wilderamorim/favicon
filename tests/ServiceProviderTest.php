<?php

namespace ElePHPant\Favicon\Tests;

class ServiceProviderTest extends TestCase
{
    public function test_config_is_merged(): void
    {
        $this->assertSame('#ffffff', config('favicon.theme_color'));
    }
}
