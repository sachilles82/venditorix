<?php

use App\Livewire\EmpathyMaps\Create;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('renders the create page', function () {
    $this->get(route('empathy-maps.create'))->assertOk();
});

it('validates step 1 required fields', function () {
    Livewire::test(Create::class)
        ->set('name', '')
        ->set('persona_name', '')
        ->call('nextStep')
        ->assertHasErrors(['name', 'persona_name']);
});

it('advances to next step on valid input', function () {
    Livewire::test(Create::class)
        ->set('name', 'Test Map')
        ->set('persona_name', 'Test Persona')
        ->call('nextStep')
        ->assertSet('step', 2);
});

it('saves an empathy map', function () {
    Livewire::test(Create::class)
        ->set('name', 'Mein Verkaufstest')
        ->set('persona_name', 'Skeptischer Käufer')
        ->set('buying_stage', 'vergleich')
        ->set('trust', 2)
        ->set('price_focus', 4)
        ->set('risk_aversion', 5)
        ->set('advice_need', 3)
        ->set('sees', [['text' => 'viele Angebote', 'evidence' => 'annahme']])
        ->set('hears', [['text' => 'Freunde warnen', 'evidence' => 'annahme']])
        ->set('says_does', [['text' => 'vergleicht lange', 'evidence' => 'annahme']])
        ->set('thinks_feels', [['text' => 'will keinen Fehler', 'evidence' => 'annahme']])
        ->set('pains', [['text' => 'Angst vor Fehlkauf', 'evidence' => 'annahme', 'priority' => 1]])
        ->set('gains', [['text' => 'Sicherheit', 'evidence' => 'annahme', 'priority' => 1]])
        ->set('step', 7)
        ->call('save')
        ->assertRedirect();

    $map = EmpathyMap::where('user_id', $this->user->id)->where('is_template', false)->first();
    expect($map)->not->toBeNull()
        ->and($map->name)->toBe('Mein Verkaufstest')
        ->and($map->persona_name)->toBe('Skeptischer Käufer')
        ->and($map->trust)->toBe(2)
        ->and($map->generated_summary)->not->toBeNull();
});

it('toggles items in chip fields', function () {
    $component = Livewire::test(Create::class)
        ->call('toggleItem', 'sees', 'Online-Bewertungen');

    expect($component->get('sees'))->toHaveCount(1);
    expect($component->get('sees')[0]['text'])->toBe('Online-Bewertungen');

    $component->call('toggleItem', 'sees', 'Online-Bewertungen');

    expect($component->get('sees'))->toHaveCount(0);
});

it('loads template data from query param', function () {
    $template = EmpathyMap::factory()->template()->create([
        'persona_name' => 'Template Persona',
        'trust' => 1,
        'price_focus' => 5,
    ]);

    Livewire::withQueryParams(['template' => $template->id])
        ->test(Create::class)
        ->assertSet('persona_name', 'Template Persona')
        ->assertSet('trust', 1)
        ->assertSet('price_focus', 5);
});
