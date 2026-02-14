<?php

namespace LaravelDataOptimizer;

use Illuminate\Support\ServiceProvider;
use LaravelDataOptimizer\Console\PartitionMakeCommand;
use LaravelDataOptimizer\Console\PartitionSyncCommand;

class LaravelDataOptimizerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/data-optimizer.php',
            'data-optimizer'
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PartitionMakeCommand::class,
                PartitionSyncCommand::class,
            ]);
        }

        $this->publishes([
            __DIR__ . '/../config/data-optimizer.php' => config_path('data-optimizer.php'),
        ], 'data-optimizer-config');
    }
}
