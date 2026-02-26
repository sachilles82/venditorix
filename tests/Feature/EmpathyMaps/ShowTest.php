<?php

use App\Ai\Agents\EmpathyMapAnalysisAgent;
use App\Livewire\EmpathyMaps\Show;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders show page for own map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    $this->get(route('empathy-maps.show', $map))->assertOk();
});

it('returns 403 for other user map', function () {
    $otherUser = User::factory()->create();
    $map = EmpathyMap::factory()->forUser($otherUser)->create();

    $this->get(route('empathy-maps.show', $map))->assertForbidden();
});

it('displays persona name', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'persona_name' => 'Skeptischer Privatkunde',
    ]);

    $this->get(route('empathy-maps.show', $map))
        ->assertOk()
        ->assertSee('Skeptischer Privatkunde');
});

it('shows AI analysis placeholder when no analysis exists', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'ai_analysis' => null,
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->assertSee('AI-Analyse generieren');
});

it('generates AI analysis and stores it on the empathy map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    EmpathyMapAnalysisAgent::fake([
        [
            'marketing' => ['Verwende Social Proof in der Kommunikation'],
            'vertrieb' => ['Beginne das Gespraech mit offenen Fragen'],
            'produkt' => ['Biete eine kostenlose Testphase an'],
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->call('generateAiAnalysis')
        ->assertSee('Verwende Social Proof in der Kommunikation')
        ->assertSee('Beginne das Gespraech mit offenen Fragen')
        ->assertSee('Biete eine kostenlose Testphase an');

    $map->refresh();
    expect($map->ai_analysis)->toBeArray()
        ->and($map->ai_analysis['marketing'])->toHaveCount(1)
        ->and($map->ai_analysis['vertrieb'])->toHaveCount(1)
        ->and($map->ai_analysis['produkt'])->toHaveCount(1);
});

it('stores AI analysis metadata with provider model and token info', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    EmpathyMapAnalysisAgent::fake([
        [
            'marketing' => ['Test-Empfehlung'],
            'vertrieb' => ['Test-Empfehlung'],
            'produkt' => ['Test-Empfehlung'],
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->call('generateAiAnalysis');

    $map->refresh();
    expect($map->ai_analysis_meta)->toBeArray()
        ->and($map->ai_analysis_meta)->toHaveKeys([
            'provider', 'model', 'prompt_tokens', 'completion_tokens', 'cost', 'generated_at',
        ])
        ->and($map->ai_analysis_meta['prompt_tokens'])->toBeInt()
        ->and($map->ai_analysis_meta['completion_tokens'])->toBeInt()
        ->and($map->ai_analysis_meta['cost'])->toBeNumeric()
        ->and($map->ai_analysis_meta['generated_at'])->toBeString();
});

it('displays existing AI analysis results', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'ai_analysis' => [
            'marketing' => ['Nutze Testimonials bestehender Kunden'],
            'vertrieb' => ['Stelle Vertrauen durch Transparenz her'],
            'produkt' => ['Vereinfache den Onboarding-Prozess'],
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->assertSee('Nutze Testimonials bestehender Kunden')
        ->assertSee('Stelle Vertrauen durch Transparenz her')
        ->assertSee('Vereinfache den Onboarding-Prozess')
        ->assertSee('Erneut generieren');
});

it('can regenerate AI analysis over existing one', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'ai_analysis' => [
            'marketing' => ['Alte Empfehlung'],
            'vertrieb' => ['Alte Empfehlung'],
            'produkt' => ['Alte Empfehlung'],
        ],
    ]);

    EmpathyMapAnalysisAgent::fake([
        [
            'marketing' => ['Neue Marketing-Empfehlung'],
            'vertrieb' => ['Neue Vertriebs-Empfehlung'],
            'produkt' => ['Neue Produkt-Empfehlung'],
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->call('generateAiAnalysis');

    $map->refresh();
    expect($map->ai_analysis['marketing'][0])->toBe('Neue Marketing-Empfehlung');
});

it('displays AI analysis metadata in the view', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create([
        'ai_analysis' => [
            'marketing' => ['Test'],
            'vertrieb' => ['Test'],
            'produkt' => ['Test'],
        ],
        'ai_analysis_meta' => [
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'prompt_tokens' => 1200,
            'completion_tokens' => 450,
            'cost' => 0.0034,
            'generated_at' => '2026-02-26T14:30:00+00:00',
        ],
    ]);

    Livewire::test(Show::class, ['empathyMap' => $map])
        ->assertSee('deepseek/deepseek-chat')
        ->assertSee('1.200')
        ->assertSee('450')
        ->assertSee('26.02.2026 14:30');
});
