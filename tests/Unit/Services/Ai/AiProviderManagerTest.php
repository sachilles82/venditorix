<?php

use App\Contracts\AiProvider;
use App\Services\Ai\AiProviderManager;
use App\Services\Ai\FakeProvider;

uses(Tests\TestCase::class);

test('manager resolves fake provider', function () {
    $manager = app(AiProviderManager::class);

    $provider = $manager->resolve('fake');

    expect($provider)->toBeInstanceOf(FakeProvider::class);
});

test('manager throws on unknown provider', function () {
    $manager = app(AiProviderManager::class);

    $manager->resolve('nonexistent');
})->throws(InvalidArgumentException::class);

test('ai provider interface resolves from container', function () {
    config(['ai.default' => 'fake']);

    $provider = app(AiProvider::class);

    expect($provider)->toBeInstanceOf(FakeProvider::class);
});
