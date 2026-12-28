<?php

namespace ElePHPant\Favicon;

use ElePHPant\Favicon\Console\GenerateCommand;
use Illuminate\Support\ServiceProvider;

final class FaviconServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/favicon.php', 'favicon');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/favicon.php' => $this->app->configPath('favicon.php')], 'favicon-config');
            $this->commands([GenerateCommand::class]);
        }
    }
}
