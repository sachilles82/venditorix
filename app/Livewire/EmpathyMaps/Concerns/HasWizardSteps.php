<?php

namespace App\Livewire\EmpathyMaps\Concerns;

trait HasWizardSteps
{
    public int $step = 1;

    // Step 1: Grundprofil
    public string $name = '';

    public string $persona_name = '';

    public string $age_range = '';

    public string $product = '';

    public string $market = '';

    public string $buying_stage = 'erstinformation';

    public string $data_sources = '';

    // Step 2: Verhaltensregler
    public int $trust = 3;

    public int $price_focus = 3;

    public int $risk_aversion = 3;

    public int $advice_need = 3;

    // Steps 3-6: Map arrays
    /** @var array<int, array{text: string, evidence: string}> */
    public array $sees = [];

    /** @var array<int, array{text: string, evidence: string}> */
    public array $hears = [];

    /** @var array<int, array{text: string, evidence: string}> */
    public array $says_does = [];

    /** @var array<int, array{text: string, evidence: string}> */
    public array $thinks_feels = [];

    /** @var array<int, array{text: string, evidence: string, priority: int}> */
    public array $pains = [];

    /** @var array<int, array{text: string, evidence: string, priority: int}> */
    public array $gains = [];

    /** @var array<int, array{text: string, evidence: string}> */
    public array $barriers = [];

    /** @var array<int, array{text: string, weight: int}> */
    public array $decision_criteria = [];

    // Step 7: Review
    public string $custom_notes = '';

    public bool $save_as_template = false;

    // Custom input temporaries
    public string $customSees = '';

    public string $customHears = '';

    public string $customSaysDoes = '';

    public string $customThinksFeels = '';

    public string $customPains = '';

    public string $customGains = '';

    public string $customBarriers = '';

    public string $customCriterion = '';

    public function nextStep(): void
    {
        $this->validateStep();
        $this->step = min($this->step + 1, 7);
    }

    public function previousStep(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->step) {
            $this->step = $step;
        }
    }

    public function validateStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'name' => ['required', 'string', 'max:255'],
                'persona_name' => ['required', 'string', 'max:255'],
                'buying_stage' => ['required', 'string'],
            ]);
        }
    }

    public function toggleItem(string $field, string $text, string $evidence = 'annahme'): void
    {
        $items = $this->$field;
        $existingIndex = collect($items)->search(fn (array $item) => $item['text'] === $text);

        if ($existingIndex !== false) {
            unset($items[$existingIndex]);
            $items = array_values($items);

            if (in_array($field, ['pains', 'gains'])) {
                $items = $this->reindexPriorities($items);
            }

            $this->$field = $items;

            return;
        }

        $newItem = ['text' => $text, 'evidence' => $evidence];

        if (in_array($field, ['pains', 'gains'])) {
            $newItem['priority'] = count($items) + 1;
        }

        $items[] = $newItem;
        $this->$field = $items;
    }

    public function updateEvidence(string $field, int $index, string $evidence): void
    {
        $items = $this->$field;

        if (isset($items[$index])) {
            $items[$index]['evidence'] = $evidence;
            $this->$field = $items;
        }
    }

    public function addCustomItem(string $field): void
    {
        $propMap = [
            'sees' => 'customSees',
            'hears' => 'customHears',
            'says_does' => 'customSaysDoes',
            'thinks_feels' => 'customThinksFeels',
            'pains' => 'customPains',
            'gains' => 'customGains',
            'barriers' => 'customBarriers',
            'decision_criteria' => 'customCriterion',
        ];

        $prop = $propMap[$field] ?? null;

        if (! $prop || blank($this->$prop)) {
            return;
        }

        $text = trim($this->$prop);

        if ($field === 'decision_criteria') {
            $items = $this->$field;
            $items[] = ['text' => $text, 'weight' => 3];
            $this->$field = $items;
        } else {
            $this->toggleItem($field, $text);
        }

        $this->$prop = '';
    }

    public function removeItem(string $field, int $index): void
    {
        $items = $this->$field;

        if (! isset($items[$index])) {
            return;
        }

        unset($items[$index]);
        $items = array_values($items);

        if (in_array($field, ['pains', 'gains'])) {
            $items = $this->reindexPriorities($items);
        }

        $this->$field = $items;
    }

    public function moveItem(string $field, int $index, string $direction): void
    {
        $items = $this->$field;
        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if (! isset($items[$index]) || ! isset($items[$swapIndex])) {
            return;
        }

        [$items[$index], $items[$swapIndex]] = [$items[$swapIndex], $items[$index]];

        if (in_array($field, ['pains', 'gains'])) {
            $items = $this->reindexPriorities($items);
        }

        $this->$field = $items;
    }

    public function updateWeight(int $index, int $weight): void
    {
        $items = $this->decision_criteria;

        if (isset($items[$index])) {
            $items[$index]['weight'] = $weight;
            $this->decision_criteria = $items;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function reindexPriorities(array $items): array
    {
        foreach ($items as $i => &$item) {
            $item['priority'] = $i + 1;
        }

        return $items;
    }
}
