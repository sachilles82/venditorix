<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use InvalidArgumentException;

class AiProviderManager
{
    /** @var array<string, class-string<AiProvider>> */
    protected array $providers = [
        'fake' => FakeProvider::class,
        'deepseek' => DeepSeekProvider::class,
    ];

    public function resolve(?string $provider = null): AiProvider
    {
        $provider ??= config('ai.default');

        if (! isset($this->providers[$provider])) {
            throw new InvalidArgumentException("AI provider [{$provider}] is not supported.");
        }

        return app($this->providers[$provider]);
    }

    public function register(string $name, string $class): void
    {
        $this->providers[$name] = $class;
    }
}
