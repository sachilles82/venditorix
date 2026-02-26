<?php

use App\Ai\Agents\ReframeLogicAgent;
use App\Enums\CustomerNeed;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\MessageRole;

test('reframe few-shots contain no tag questions in suggestion', function () {
    $agent = new ReframeLogicAgent('Test belief', CustomerNeed::Sicherheit);
    $messages = iterator_to_array($agent->messages());

    $assistantMessages = array_filter($messages, fn (Message $m) => $m->role === MessageRole::Assistant);

    foreach ($assistantMessages as $msg) {
        $data = json_decode($msg->content, true);
        if (isset($data['suggestion'])) {
            expect($data['suggestion'])->not->toContain('oder?');
            expect($data['suggestion'])->not->toContain('nicht wahr?');
            expect($data['suggestion'])->not->toContain('stimmts?');
            expect($data['suggestion'])->not->toContain("stimmt's?");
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
