<?php

namespace App\Livewire\Scripts;

use App\Models\Script;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Show extends Component
{
    public Script $script;

    /** @var array<int, string> */
    protected static array $stageDefinitions = [
        1 => 'Aufwärmphase und Vertrauensaufbau',
        2 => 'Nutzenvermittlung und Erlaubnis einholen',
        3 => 'Einstieg mit 1. Wertefrage',
        4 => 'Vertiefung mittels weiterer Wertefragen',
        5 => 'Abstrakte Informationsbestandteile hinterfragen',
        6 => 'Bedarfsweckung mit offener Checkliste',
        7 => 'Wiederholung und Zusammenfassung',
        8 => 'Dominante Kaufmotive ermitteln',
        9 => 'Kaufbereitschaftstest und Vorabschluss',
        10 => 'Dominante Kaufmotive bedienen',
        11 => 'Kaufbereitschaftstest mit Erledigungsvermerk',
        12 => 'Verkaufsabschluss',
    ];

    public function mount(Script $script): void
    {
        abort_unless($script->user_id === Auth::id(), 403);
        $this->script = $script->load('stages');
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function stageCards(): array
    {
        $existingStages = $this->script->stages->keyBy('stage_number');

        $cards = [];
        foreach (static::$stageDefinitions as $number => $name) {
            $stage = $existingStages->get($number);
            $cards[] = [
                'number' => $number,
                'name' => $name,
                'stage' => $stage,
                'status' => $stage?->status,
                'preview' => $stage?->generated_text ? mb_substr($stage->generated_text, 0, 80).'...' : null,
                'locked' => $stage === null,
            ];
        }

        return $cards;
    }

    public function render()
    {
        return view('livewire.scripts.show');
    }
}
