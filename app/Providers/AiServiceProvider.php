<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Services\Ai\AiProviderManager;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiProviderManager::class);

        $this->app->bind(AiProvider::class, function ($app) {
            return $app->make(AiProviderManager::class)->resolve();
        });
    }
}
