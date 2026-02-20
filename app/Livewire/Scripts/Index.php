<?php

namespace App\Livewire\Scripts;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    #[Computed]
    public function scripts()
    {
        return Auth::user()->scripts()->with(['industry', 'product', 'targetAudience', 'stages'])->latest()->get();
    }

    public function render()
    {
        return view('livewire.scripts.index');
    }
}
