<?php

namespace ElePHPant\Favicon\Tests;

use Illuminate\Support\Facades\Artisan;

class GenerateCommandTest extends TestCase
{
    public function test_generates_from_the_argument(): void
    {
        [$code, $output] = $this->generate(['source' => $this->makeImage(600, 600)]);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('favicon.ico', $output);
        $this->assertFileExists($this->publicPath.'/icon-mask.png');
    }

    public function test_uses_the_configuration_when_there_is_no_argument(): void
    {
        config()->set('favicon.source', $this->makeImage(600, 600));
        config()->set('favicon.path', 'icons');
        config()->set('app.name', 'From app.name');

        [$code, $output] = $this->generate();

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('From app.name', (string) file_get_contents($this->publicPath.'/icons/manifest.webmanifest'));
    }

    public function test_relative_paths_start_at_the_project_root(): void
    {
        [$code, $output] = $this->generate(['source' => 'resources/images/missing.png']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString(base_path('resources/images/missing.png'), $output);
    }

    public function test_existing_files_need_force(): void
    {
        $source = $this->makeImage(600, 600);
        $this->generate(['source' => $source]);

        [$code, $output] = $this->generate(['source' => $source]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('--force', $output);

        [$code] = $this->generate(['source' => $source, '--force' => true]);
        $this->assertSame(0, $code);
    }

    public function test_warns_about_a_leftover_svg(): void
    {
        file_put_contents($this->publicPath.'/icon.svg', '<svg/>');

        [$code, $output] = $this->generate(['source' => $this->makeImage(600, 600)]);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('icon.svg', $output);
        $this->assertStringContainsString('no longer referenced', $output);
    }

    public function test_an_invalid_color_is_reported(): void
    {
        config()->set('favicon.theme_color', 'red');

        [$code, $output] = $this->generate(['source' => $this->makeImage(600, 600)]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('Invalid color', $output);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{int, string}
     */
    private function generate(array $arguments = []): array
    {
        // Testbench mocks console output by default; we want the real text.
        $this->withoutMockingConsoleOutput();

        return [Artisan::call('favicon:generate', $arguments), Artisan::output()];
    }
}
