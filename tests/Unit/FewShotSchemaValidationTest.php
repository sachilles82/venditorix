<?php

use App\Ai\Agents\ReframeLogicAgent;
use App\Enums\CustomerNeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\MessageRole;

uses(Tests\TestCase::class, RefreshDatabase::class);

test('reframe few-shots contain no tag questions in principle or folk_rule', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = array_filter($messages, fn (Message $m) => $m->role === MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        foreach (['principle', 'folk_rule'] as $field) {
            if (isset($data[$field])) {
                expect($data[$field])->not->toContain('oder?');
                expect($data[$field])->not->toContain('nicht wahr?');
                expect($data[$field])->not->toContain('stimmts?');
                expect($data[$field])->not->toContain("stimmt's?");
            }
        }
    }
});

test('stage01 few-shot wirklichkeiten use a/b/c/d keys not a_teil/b_teil', function () {
    $script = \App\Models\Script::factory()->make(['id' => 1]);
    $script->setRelation('beliefs', collect());
    $script->setRelation('industry', \App\Models\Industry::factory()->make());
    $script->setRelation('product', \App\Models\Product::factory()->make());
    $script->setRelation('targetAudience', \App\Models\TargetAudience::factory()->make());

    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = array_filter($messages, fn ($m) => $m->role === \Laravel\Ai\Messages\MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['wirklichkeiten'])) {
            foreach ($data['wirklichkeiten'] as $w) {
                expect($w)->toHaveKeys(['a', 'b', 'c', 'd', 'belief_reference', 'psychological_layer', 'is_deduced', 'dornen_vermieden']);
                expect($w)->not->toHaveKey('a_teil');
                expect($w)->not->toHaveKey('b_teil');
            }
        }
    }
});

test('reframe few-shots contain no MBA terminology', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);
    $messages = iterator_to_array($agent->messages());

    $mbaTerms = ['Mehrwert', 'wertstiftend', 'operative Souveraenitaet', 'Operative Kontinuitaet', 'Handlungsfaehigkeit durch Struktur'];

    $assistantMessages = array_filter($messages, fn (Message $m) => $m->role === MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $content = $msg->content;
        foreach ($mbaTerms as $term) {
            expect($content)->not->toContain($term);
        }
    }
});

test('stage01 few-shot user contexts use folk_rule and principle format', function () {
    $script = \App\Models\Script::factory()->make(['id' => 1]);
    $script->setRelation('beliefs', collect());
    $script->setRelation('industry', \App\Models\Industry::factory()->make());
    $script->setRelation('product', \App\Models\Product::factory()->make());
    $script->setRelation('targetAudience', \App\Models\TargetAudience::factory()->make());

    $agent = new \App\Ai\Agents\Stage01WarmUpAgent($script);
    $messages = iterator_to_array($agent->messages());

    $userMessages = array_filter($messages, fn ($m) => $m->role === \Laravel\Ai\Messages\MessageRole::User);

    $hasNewFormat = false;
    foreach ($userMessages as $msg) {
        if (str_contains($msg->content, 'RICHTUNGS-IMPULS (folk_rule)')) {
            $hasNewFormat = true;
            expect($msg->content)->toContain('KONTROLL-REFERENZ (principle)');
        }
    }

    expect($hasNewFormat)->toBeTrue();
});
