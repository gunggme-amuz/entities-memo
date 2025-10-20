<?php

namespace EntitiesMemo;

use Illuminate\Support\ServiceProvider;
use EntitiesMemo\Services\MemoService;
use EntitiesMemo\Services\TypeCaster;

class EntitiesMemoServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../config/entities-memo.php',
            'entities-memo'
        );

        // Register TypeCaster as singleton
        $this->app->singleton(TypeCaster::class, function ($app) {
            return new TypeCaster();
        });

        // Register MemoService as singleton
        $this->app->singleton(MemoService::class, function ($app) {
            return new MemoService($app->make(TypeCaster::class));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'entities-memo-migrations');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/entities-memo.php' => config_path('entities-memo.php'),
        ], 'entities-memo-config');

        // Load migrations automatically if in console
        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }
    }
}
