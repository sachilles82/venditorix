<?php

namespace App\Livewire\Settings;

use App\Models\AiModelPrice;
use App\Models\AiProviderSetting;
use App\Services\AiProviderService;
use Flux;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AiProviders extends Component
{
    public ?string $editingProvider = null;

    /** @var array<string, array{input: string, output: string}> */
    public array $editingPrices = [];

    public ?string $editingModel = null;

    public function mount(): void
    {
        $service = app(AiProviderService::class);
        $configured = $service->getConfiguredProviders();
        $existingSlugs = AiProviderSetting::pluck('provider_slug')->all();
        $nextOrder = (AiProviderSetting::max('sort_order') ?? -1) + 1;

        foreach ($configured as $slug => $provider) {
            if (! in_array($slug, $existingSlugs) && $service->isActivatable($slug)) {
                AiProviderSetting::create([
                    'provider_slug' => $slug,
                    'is_enabled' => true,
                    'sort_order' => $nextOrder++,
                ]);
            }
        }
    }

    /**
     * @return array<string, array{slug: string, label: string, has_key: bool, is_enabled: bool, default_model: string|null, sort_order: int, models: array, activatable: bool, priority_label: string|null}>
     */
    #[Computed]
    public function providers(): array
    {
        $service = app(AiProviderService::class);
        $configured = $service->getConfiguredProviders();
        $settings = AiProviderSetting::all()->keyBy('provider_slug');
        $prices = AiModelPrice::all()->groupBy('provider_slug');

        $result = [];
        foreach ($configured as $slug => $provider) {
            $setting = $settings->get($slug);
            $providerPrices = $prices->get($slug, collect())->keyBy('model_slug');

            $models = [];
            foreach ($provider['models'] as $modelSlug => $modelConfig) {
                $dbPrice = $providerPrices->get($modelSlug);
                $inputPrice = $dbPrice ? (float) $dbPrice->input_price_per_1m : $modelConfig['default_input_price_per_1m'];
                $outputPrice = $dbPrice ? (float) $dbPrice->output_price_per_1m : $modelConfig['default_output_price_per_1m'];

                $models[$modelSlug] = [
                    'label' => $modelConfig['label'],
                    'input_price' => $inputPrice,
                    'output_price' => $outputPrice,
                    'blended_price' => round((3 * $inputPrice + $outputPrice) / 4, 4),
                    'has_db_override' => $dbPrice !== null,
                    'context_window' => $modelConfig['context_window'] ?? "\u{2014}",
                    'max_output' => $modelConfig['max_output'] ?? "\u{2014}",
                    'json_support' => $modelConfig['json_support'] ?? "\u{2014}",
                    'batch_discount' => $modelConfig['batch_discount'] ?? "\u{2014}",
                    'cache_discount' => $modelConfig['cache_discount'] ?? "\u{2014}",
                    'status' => $modelConfig['status'] ?? 'current',
                    'suitability' => $modelConfig['suitability'] ?? 'high',
                    'source_url' => $modelConfig['source_url'] ?? null,
                ];
            }

            $result[$slug] = [
                'slug' => $slug,
                'label' => $provider['label'],
                'has_key' => $provider['has_key'],
                'is_enabled' => $setting?->is_enabled ?? false,
                'default_model' => $setting?->default_model ?? config("ai.providers.{$slug}.default_model"),
                'sort_order' => $setting?->sort_order ?? 99,
                'models' => $models,
                'activatable' => $service->isActivatable($slug),
            ];
        }

        uasort($result, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        $enabledIndex = 0;
        foreach ($result as $slug => &$provider) {
            if ($provider['is_enabled']) {
                $provider['priority_label'] = match ($enabledIndex) {
                    0 => 'Primär',
                    1 => 'Fallback',
                    default => 'Fallback '.$enabledIndex,
                };
                $enabledIndex++;
            } else {
                $provider['priority_label'] = null;
            }
        }
        unset($provider);

        return $result;
    }

    public function toggleProvider(string $slug): void
    {
        $service = app(AiProviderService::class);
        if (! $service->isActivatable($slug)) {
            return;
        }

        $setting = AiProviderSetting::firstOrCreate(
            ['provider_slug' => $slug],
            ['sort_order' => (AiProviderSetting::max('sort_order') ?? 0) + 1],
        );

        $setting->update(['is_enabled' => ! $setting->is_enabled]);
        unset($this->providers);
    }

    public function updateSortOrder(string $id, int $position): void
    {
        $providers = $this->providers;
        $slugs = array_keys($providers);

        $oldIndex = array_search($id, $slugs);
        if ($oldIndex === false) {
            return;
        }

        array_splice($slugs, $oldIndex, 1);
        array_splice($slugs, $position, 0, [$id]);

        foreach ($slugs as $order => $slug) {
            AiProviderSetting::updateOrCreate(
                ['provider_slug' => $slug],
                ['sort_order' => $order],
            );
        }

        unset($this->providers);
    }

    public function setDefaultModel(string $providerSlug, string $modelSlug): void
    {
        AiProviderSetting::updateOrCreate(
            ['provider_slug' => $providerSlug],
            ['default_model' => $modelSlug],
        );

        unset($this->providers);
    }

    public function openPriceEditor(string $providerSlug): void
    {
        $this->editingProvider = $providerSlug;
        $this->editingPrices = [];

        $provider = $this->providers[$providerSlug] ?? null;
        if (! $provider) {
            return;
        }

        foreach ($provider['models'] as $modelSlug => $model) {
            $this->editingPrices[$modelSlug] = [
                'input' => number_format($model['input_price'], 4, '.', ''),
                'output' => number_format($model['output_price'], 4, '.', ''),
            ];
        }

        $this->modal('edit-prices')->show();
    }

    public function openSinglePriceEditor(string $providerSlug, string $modelSlug): void
    {
        $this->editingProvider = $providerSlug;
        $this->editingModel = $modelSlug;
        $this->editingPrices = [];

        $provider = $this->providers[$providerSlug] ?? null;
        $model = $provider['models'][$modelSlug] ?? null;
        if (! $model) {
            return;
        }

        $this->editingPrices[$modelSlug] = [
            'input' => number_format($model['input_price'], 4, '.', ''),
            'output' => number_format($model['output_price'], 4, '.', ''),
        ];

        $this->modal('edit-single-price')->show();
    }

    public function savePrices(): void
    {
        if (! $this->editingProvider) {
            return;
        }

        foreach ($this->editingPrices as $modelSlug => $prices) {
            AiModelPrice::updateOrCreate(
                ['provider_slug' => $this->editingProvider, 'model_slug' => $modelSlug],
                [
                    'input_price_per_1m' => $prices['input'],
                    'output_price_per_1m' => $prices['output'],
                ],
            );
        }

        $modalName = $this->editingModel ? 'edit-single-price' : 'edit-prices';

        $this->editingProvider = null;
        $this->editingModel = null;
        $this->editingPrices = [];
        unset($this->providers);

        $this->modal($modalName)->close();
    }

    public function refreshPrices(): void
    {
        try {
            $service = app(AiProviderService::class);
            $count = $service->fetchPricesFromOpenRouter();

            Flux::toast(
                text: "{$count} Modellpreise aktualisiert.",
                variant: 'success',
            );
        } catch (ConnectionException|RequestException $e) {
            Flux::toast(
                text: 'Preise konnten nicht abgerufen werden: '.$e->getMessage(),
                variant: 'danger',
            );
        }

        unset($this->providers, $this->pricesLastUpdated);
    }

    #[Computed]
    public function pricesLastUpdated(): ?string
    {
        $latest = AiModelPrice::max('updated_at');

        return $latest
            ? \Illuminate\Support\Carbon::parse($latest)->diffForHumans()
            : null;
    }

    public function render()
    {
        return view('livewire.settings.ai-providers');
    }
}
