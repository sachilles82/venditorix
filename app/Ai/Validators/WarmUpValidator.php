<?php

namespace App\Ai\Validators;

use App\Ai\Support\EmpathyKernel;
use App\Models\Script;
use App\Support\FuchsVokabular;
use App\Support\PsychologicalThornMap;

class WarmUpValidator
{
    public function __construct(
        private Script $script,
        private ?EmpathyKernel $kernel = null,
    ) {}

    /**
     * Weist jeder Wirklichkeit programmatisch einen psychological_layer zu.
     *
     * @param  array<int, array{a: string, b: string, c: string, d: string}>  $wirklichkeiten
     * @return array<int, array{a: string, b: string, c: string, d: string, psychological_layer: string}>
     */
    public function assignLayers(array $wirklichkeiten): array
    {
        $layerMap = [
            0 => 'environment',
            1 => 'experience',
            2 => 'values',
        ];

        foreach ($wirklichkeiten as $index => &$w) {
            $w['psychological_layer'] = $layerMap[$index] ?? 'values';
        }

        return $wirklichkeiten;
    }

    /**
     * Prüft die generierten Wirklichkeiten.
     *
     * @param  array<int, array{a: string, b: string, c: string, d: string, psychological_layer: string, belief_reference: string|null}>  $wirklichkeiten
     */
    public function validate(array $wirklichkeiten): WarmUpValidationResult
    {
        $violations = [];

        $violations = array_merge(
            $violations,
            $this->checkDornen($wirklichkeiten),
            $this->checkBruecke($wirklichkeiten),
            $this->checkDTagVariation($wirklichkeiten),
            $this->checkMonotonie($wirklichkeiten),
            $this->checkHalluzination($wirklichkeiten),
            $this->checkScharnier($wirklichkeiten),
            $this->checkLaenge($wirklichkeiten),
        );

        if ($this->kernel) {
            $violations = array_merge(
                $violations,
                $this->checkMirrorTokens($wirklichkeiten),
                $this->checkLongingPresence($wirklichkeiten),
            );
        }

        $violations = array_merge($violations, $this->checkAkademik($wirklichkeiten));

        $hasCritical = ! empty(array_filter($violations, fn ($v) => $v['severity'] === 'critical'));

        return new WarmUpValidationResult(
            violations: $violations,
            hasCritical: $hasCritical,
        );
    }

    private function checkDornen(array $wirklichkeiten): array
    {
        $violations = [];
        $beliefs = $this->script->beliefs;

        foreach ($wirklichkeiten as $index => $w) {
            $bcText = mb_strtolower($w['b'].' '.$w['c']);

            foreach ($beliefs as $belief) {
                $thorns = PsychologicalThornMap::extractCoreKeywords($belief->text);

                foreach ($thorns as $thorn) {
                    $thornLower = mb_strtolower($thorn);

                    if (str_contains($bcText, $thornLower)) {
                        $violations[] = [
                            'type' => 'dornen',
                            'severity' => 'warning',
                            'block_index' => $index,
                            'message' => "Das Wort \"{$thorn}\" ist ein Dorn aus dem Belief \"{$belief->text}\". "
                                .'Spiegle das Bedenken und löse es wertorientiert auf, ohne das Reizwort zu verwenden.',
                            'details' => [
                                'thorn' => $thorn,
                                'belief' => $belief->text,
                                'found_in' => str_contains(mb_strtolower($w['b']), $thornLower) ? 'b' : 'c',
                            ],
                        ];
                    }
                }
            }
        }

        if (count($violations) >= 2) {
            foreach ($violations as &$v) {
                $v['severity'] = 'critical';
            }
        }

        return $violations;
    }

    private function checkBruecke(array $wirklichkeiten): array
    {
        $violations = [];

        $lastIndex = count($wirklichkeiten) - 1;
        if ($lastIndex < 0) {
            return $violations;
        }

        $lastW = $wirklichkeiten[$lastIndex];
        $cText = mb_strtolower($lastW['c']);

        $productName = mb_strtolower($this->script->product->name ?? '');
        $pitchPhrases = [
            'unser produkt', 'unsere lösung', 'unser angebot',
            'unsere dienstleistung', 'wir bieten', 'wir garantieren',
            'unser service', 'unsere technologie',
        ];

        if ($productName && str_contains($cText, $productName)) {
            $violations[] = [
                'type' => 'pitch',
                'severity' => 'critical',
                'block_index' => $lastIndex,
                'message' => "Der C-Teil der 3. Wirklichkeit nennt das Produkt direkt (\"{$this->script->product->name}\"). "
                    .'Die Brücke soll partnerschaftlich formuliert sein: '
                    .'"Unter Umständen sind wir der richtige Partner, wenn..." statt direkter Produktwerbung.',
            ];
        }

        foreach ($pitchPhrases as $phrase) {
            if (str_contains($cText, $phrase)) {
                $violations[] = [
                    'type' => 'pitch',
                    'severity' => 'critical',
                    'block_index' => $lastIndex,
                    'message' => "Der C-Teil enthält Pitch-Sprache (\"{$phrase}\"). "
                        .'Formuliere partnerschaftlich statt werblich.',
                ];
                break;
            }
        }

        return $violations;
    }

    private function checkDTagVariation(array $wirklichkeiten): array
    {
        $violations = [];
        $dTags = array_map(fn ($w) => mb_strtolower(trim($w['d'])), $wirklichkeiten);

        if (count($dTags) > 1 && count(array_unique($dTags)) === 1) {
            $violations[] = [
                'type' => 'monotonie_dtag',
                'severity' => 'warning',
                'block_index' => null,
                'message' => 'Alle D-Tags sind identisch ("'.($dTags[0] ?? '').'"). Variiere zwischen verschiedenen Bestätigungstags.',
            ];
        }

        return $violations;
    }

    private function checkMonotonie(array $wirklichkeiten): array
    {
        $violations = [];

        $aStarter = array_map(fn ($w) => mb_strtolower(trim($w['a'])), $wirklichkeiten);
        if (count($aStarter) > 1 && count(array_unique($aStarter)) === 1) {
            $violations[] = [
                'type' => 'monotonie_starter',
                'severity' => 'warning',
                'block_index' => null,
                'message' => 'Alle Startsequenzen sind identisch. Nutze verschiedene Startformulierungen für mehr Natürlichkeit.',
            ];
        }

        $bStarts = array_map(function ($w) {
            $words = explode(' ', trim($w['b']));

            return mb_strtolower(implode(' ', array_slice($words, 0, 3)));
        }, $wirklichkeiten);

        if (count($bStarts) > 1 && count(array_unique($bStarts)) === 1) {
            $violations[] = [
                'type' => 'monotonie_b',
                'severity' => 'warning',
                'block_index' => null,
                'message' => 'Alle B-Teile beginnen gleich. Variiere die Wahrnehmungsbrücken.',
            ];
        }

        return $violations;
    }

    private function checkHalluzination(array $wirklichkeiten): array
    {
        $violations = [];

        foreach ($wirklichkeiten as $index => $w) {
            $bText = $w['b'];

            if (preg_match('/\b\d{2,}\s*(?:Prozent|%|Euro|CHF|Mal|Jahre?|Monate?)\b/i', $bText)) {
                $violations[] = [
                    'type' => 'halluzination',
                    'severity' => 'warning',
                    'block_index' => $index,
                    'message' => 'Der B-Teil enthält eine konkrete Zahl. Stelle sicher, dass diese aus dem Kontext ableitbar ist.',
                ];
            }
        }

        return $violations;
    }

    private function checkScharnier(array $wirklichkeiten): array
    {
        $violations = [];
        $scharniere = ['weil', 'denn', 'da ', 'schliesslich', 'schließlich', 'und '];

        foreach ($wirklichkeiten as $index => $w) {
            $cStart = mb_strtolower(trim($w['c']));
            $hasScharnier = false;

            foreach ($scharniere as $s) {
                if (str_starts_with($cStart, $s)) {
                    $hasScharnier = true;
                    break;
                }
            }

            if (! $hasScharnier) {
                $violations[] = [
                    'type' => 'scharnier',
                    'severity' => 'warning',
                    'block_index' => $index,
                    'message' => 'Der C-Teil beginnt nicht mit einem kausalen Scharnier (weil, denn, da, schliesslich). '
                        .'Ein Scharnier verbindet B und C logisch.',
                ];
            }
        }

        return $violations;
    }

    private function checkLaenge(array $wirklichkeiten): array
    {
        $violations = [];
        $mood = $this->script->customer_mood;

        $maxWords = match ($mood->value) {
            'genervt', 'unter-zeitdruck' => 35,
            'skeptisch' => 45,
            default => 50,
        };

        foreach ($wirklichkeiten as $index => $w) {
            $fullText = $w['a'].' '.$w['b'].' '.$w['c'];
            $wordCount = str_word_count($fullText);

            if ($wordCount > $maxWords) {
                $violations[] = [
                    'type' => 'laenge',
                    'severity' => 'warning',
                    'block_index' => $index,
                    'message' => "Wirklichkeit hat {$wordCount} Wörter (Maximum: {$maxWords} für Stimmung \"{$mood->label()}\"). Kürzer formulieren.",
                ];
            }
        }

        return $violations;
    }

    private function checkAkademik(array $wirklichkeiten): array
    {
        $violations = [];
        $blacklist = FuchsVokabular::akademikBlacklist();

        foreach ($wirklichkeiten as $index => $w) {
            $fullText = mb_strtolower($w['b'].' '.$w['c']);

            foreach ($blacklist as $term) {
                if (str_contains($fullText, mb_strtolower($term))) {
                    $violations[] = [
                        'type' => 'akademik',
                        'severity' => 'warning',
                        'block_index' => $index,
                        'message' => "Das Wort \"{$term}\" klingt nach Berater-Sprache. "
                            .'Formuliere in warmem, respektvollem Deutsch — wie ein erfahrener Berater auf Augenhöhe.',
                    ];
                    break;
                }
            }
        }

        return $violations;
    }

    private function checkMirrorTokens(array $wirklichkeiten): array
    {
        $violations = [];
        $tokens = $this->kernel->mirrorTokens ?? [];

        if (empty($tokens)) {
            return $violations;
        }

        $found = false;
        foreach ($wirklichkeiten as $w) {
            $bText = mb_strtolower($w['b']);
            foreach ($tokens as $token) {
                if (str_contains($bText, mb_strtolower($token))) {
                    $found = true;
                    break 2;
                }
            }
        }

        if (! $found) {
            $tokenList = implode(', ', array_slice($tokens, 0, 4));
            $violations[] = [
                'type' => 'mirror_token',
                'severity' => 'warning',
                'block_index' => null,
                'message' => "Keines der Mirror Tokens ({$tokenList}) taucht in den B-Teilen auf. "
                    .'Mindestens ein Wort aus der Kundensprache erhöht den Wiedererkennungseffekt.',
            ];
        }

        return $violations;
    }

    private function checkLongingPresence(array $wirklichkeiten): array
    {
        $violations = [];
        $longings = $this->kernel->longings ?? [];

        if (empty($longings)) {
            return $violations;
        }

        $found = false;
        foreach ($wirklichkeiten as $w) {
            $cText = mb_strtolower($w['c']);
            foreach ($longings as $longing) {
                $words = explode(' ', mb_strtolower($longing));
                foreach ($words as $word) {
                    if (mb_strlen($word) >= 4 && str_contains($cText, $word)) {
                        $found = true;
                        break 3;
                    }
                }
            }
        }

        if (! $found) {
            $longingList = implode(', ', array_slice($longings, 0, 3));
            $violations[] = [
                'type' => 'longing',
                'severity' => 'warning',
                'block_index' => null,
                'message' => "Die Sehnsüchte ({$longingList}) schwingen in keinem C-Teil mit. "
                    .'Richte den C-Teil auf die Sehnsüchte des Kunden aus.',
            ];
        }

        return $violations;
    }
}
