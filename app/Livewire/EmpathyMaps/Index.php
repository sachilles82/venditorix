<?php

namespace App\Livewire\EmpathyMaps;

use App\Models\EmpathyMap;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $tab = 'maps';

    #[Computed]
    public function maps(): Collection
    {
        return EmpathyMap::query()
            ->forUser(Auth::id())
            ->latest()
            ->get();
    }

    #[Computed]
    public function templates(): Collection
    {
        return EmpathyMap::query()
            ->templatesFor(Auth::id())
            ->latest()
            ->get();
    }

    public function delete(int $id): void
    {
        $map = EmpathyMap::findOrFail($id);

        if ($map->user_id !== Auth::id()) {
            return;
        }

        $map->delete();

        unset($this->maps, $this->templates);
    }

    public function render(): View
    {
        return view('livewire.empathy-maps.index');
    }
}
