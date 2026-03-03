<?php

namespace App\Services;

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

class AiProviderService
{
    /**
     * Get all providers from config with their availability status.
     *
     * @return array<string, array{label: string, models: array, has_key: bool}>
     */
    public function getConfiguredProviders(): array
    {
        $providers = [];

        foreach (config('ai.providers', []) as $slug => $provider) {
            $providers[$slug] = [
                'label' => $provider['label'] ?? $slug,
                'models' => $provider['models'] ?? [],
                'has_key' => ! empty($provider['key']),
            ];
        }

        return $providers;
    }

    /**
     * Get providers that are enabled in settings AND have an API key.
     *
     * @return Collection<int, AiProviderSetting>
     */
    public function getActiveProviders(): Collection
    {
        return AiProviderSetting::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (AiProviderSetting $s) => $this->isActivatable($s->provider_slug));
    }

    /**
     * Get failover chain: enabled providers excluding the primary, ordered by sort_order.
     *
     * @return Collection<int, AiProviderSetting>
     */
    public function getFailoverChain(string $primaryProvider): Collection
    {
        return $this->getActiveProviders()
            ->where('provider_slug', '!=', $primaryProvider)
            ->values();
    }

    /**
     * Resolve the model to use for a provider.
     * Priority: explicit model > DB override > config default_model.
     */
    public function resolveModel(string $providerSlug, ?string $explicitModel): string
    {
        if ($explicitModel) {
            return $explicitModel;
        }

        $setting = AiProviderSetting::query()
            ->where('provider_slug', $providerSlug)
            ->first();

        if ($setting?->default_model) {
            return $setting->default_model;
        }

        return config("ai.providers.{$providerSlug}.default_model", '');
    }

    /**
     * Get the global default provider and model.
     *
     * @return array{0: string, 1: string}
     */
    public function getDefault(): array
    {
        $provider = config('ai.default', 'deepseek');
        $model = $this->resolveModel($provider, config('ai.default_model'));

        return [$provider, $model];
    }

    /**
     * Make a structured AI call with explicit instructions, messages and schema.
     *
     * @param  iterable<Message>  $messages
     * @return array The parsed structured response
     */
    public function structured(
        string $instructions,
        iterable $messages,
        array $schema,
        ?string $provider = null,
        ?string $model = null,
    ): array {
        $provider ??= config('ai.default');
        $model ??= $this->resolveModel($provider, null);

        $agent = new class($instructions, $messages, $schema) implements Agent, Conversational, HasStructuredOutput
        {
            use Promptable;

            public function __construct(
                private string $systemPrompt,
                private iterable $conversationMessages,
                private array $outputSchema,
            ) {}

            public function instructions(): string
            {
                return $this->systemPrompt;
            }

            public function messages(): iterable
            {
                return $this->conversationMessages;
            }

            public function schema(JsonSchema $schema): array
            {
                return $this->outputSchema;
            }
        };

        $response = $agent->prompt(
            '',
            provider: $provider,
            model: $model,
        );

        return $response->toArray();
    }

    /**
     * Get models for a specific provider from config.
     *
     * @return array<string, array{label: string, openrouter_id: string, context_window: string, max_output: string}>
     */
    public function getModelsForProvider(string $providerSlug): array
    {
        return config("ai.providers.{$providerSlug}.models", []);
    }

    /**
     * Calculate cost for a generation.
     */
    public function calculateCost(string $providerSlug, string $modelSlug, int $promptTokens, int $completionTokens): float
    {
        $dbPrice = AiModelPrice::query()
            ->where('provider_slug', $providerSlug)
            ->where('model_slug', $modelSlug)
            ->first();

        if (! $dbPrice) {
            return 0;
        }

        $inputPrice = (float) $dbPrice->input_price_per_1m;
        $outputPrice = (float) $dbPrice->output_price_per_1m;

        return ($promptTokens / 1_000_000 * $inputPrice)
             + ($completionTokens / 1_000_000 * $outputPrice);
    }

    /**
     * Check if a provider has an API key configured.
     */
    public function hasApiKey(string $providerSlug): bool
    {
        return ! empty(config("ai.providers.{$providerSlug}.key"));
    }

    /**
     * Check if a provider is activatable (has API key configured).
     */
    public function isActivatable(string $providerSlug): bool
    {
        return $this->hasApiKey($providerSlug);
    }

    /**
     * Fetch current model prices from the OpenRouter API and store them.
     *
     * @throws \Illuminate\Http\Client\ConnectionException
     * @throws \Illuminate\Http\Client\RequestException
     */
    public function fetchPricesFromOpenRouter(): int
    {
        $response = Http::timeout(15)
            ->get('https://openrouter.ai/api/v1/models')
            ->throw();

        $openRouterModels = collect($response->json('data'));

        // Build reverse lookup: openrouter_id => [provider_slug, model_slug]
        $lookup = [];
        foreach (config('ai.providers', []) as $providerSlug => $provider) {
            foreach ($provider['models'] ?? [] as $modelSlug => $model) {
                if (! empty($model['openrouter_id'])) {
                    $lookup[$model['openrouter_id']] = [$providerSlug, $modelSlug];
                }
            }
        }

        $updated = 0;

        foreach ($openRouterModels as $orModel) {
            $orId = $orModel['id'] ?? null;
            if (! $orId || ! isset($lookup[$orId])) {
                continue;
            }

            $pricing = $orModel['pricing'] ?? [];
            $promptPrice = $pricing['prompt'] ?? null;
            $completionPrice = $pricing['completion'] ?? null;

            if ($promptPrice === null || $completionPrice === null) {
                continue;
            }

            [$providerSlug, $modelSlug] = $lookup[$orId];

            $cacheReadPrice = isset($pricing['input_cache_read'])
                ? round(floatval($pricing['input_cache_read']) * 1_000_000, 4)
                : null;

            $cacheWritePrice = isset($pricing['input_cache_write'])
                ? round(floatval($pricing['input_cache_write']) * 1_000_000, 4)
                : null;

            AiModelPrice::updateOrCreate(
                ['provider_slug' => $providerSlug, 'model_slug' => $modelSlug],
                [
                    'input_price_per_1m' => round(floatval($promptPrice) * 1_000_000, 4),
                    'output_price_per_1m' => round(floatval($completionPrice) * 1_000_000, 4),
                    'cache_read_price_per_1m' => $cacheReadPrice,
                    'cache_write_price_per_1m' => $cacheWritePrice,
                ],
            );

            $updated++;
        }

        return $updated;
    }
}
