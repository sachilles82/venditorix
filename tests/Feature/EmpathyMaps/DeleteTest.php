<?php

use App\Livewire\EmpathyMaps\Index;
use App\Models\EmpathyMap;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('deletes own map', function () {
    $map = EmpathyMap::factory()->forUser($this->user)->create();

    Livewire::test(Index::class)
        ->call('delete', $map->id);

    expect(EmpathyMap::find($map->id))->toBeNull();
});

it('cannot delete other user map', function () {
    $otherUser = User::factory()->create();
    $map = EmpathyMap::factory()->forUser($otherUser)->create();

    Livewire::test(Index::class)
        ->call('delete', $map->id);

    expect(EmpathyMap::find($map->id))->not->toBeNull();
});

it('cannot delete predefined template', function () {
    $template = EmpathyMap::factory()->template()->create();

    Livewire::test(Index::class)
        ->call('delete', $template->id);

    expect(EmpathyMap::find($template->id))->not->toBeNull();
});
