<?php

namespace App\Livewire\Scripts;

use App\Models\Script;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Edit extends Component
{
    public Script $script;

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        $this->script = $script;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.scripts.edit');
    }
}
