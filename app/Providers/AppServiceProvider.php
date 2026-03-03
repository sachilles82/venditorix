<?php

namespace App\Providers;

use App\Contracts\BeliefResonanceScorer;
use App\Services\Scoring\KeywordResonanceScorer;
use App\Services\Scoring\NullResonanceScorer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Blaze\Blaze;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BeliefResonanceScorer::class, function () {
            return match (config('venditorix.belief_resonance.scorer')) {
                'keyword' => new KeywordResonanceScorer,
                default => new NullResonanceScorer,
            };
        });

        $this->app->bind(JsonSchema::class, JsonSchemaTypeFactory::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Blaze::optimize()
            ->in(resource_path('views/components'))
            ->in(resource_path('views/components/theme-injector.blade.php'), compile: false);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }
}
