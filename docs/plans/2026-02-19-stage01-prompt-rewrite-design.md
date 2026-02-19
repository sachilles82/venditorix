# Design: Stage01WarmUpAgent Prompt-Rewrite

**Datum:** 2026-02-19
**Ziel:** Maximale Output-Qualität des Stage01WarmUpAgent — keine Halluzinationen, richtige Tonalität, aufeinander abgestimmte Wirklichkeiten.
**Ansatz:** B — Voller Kontext + komplett überarbeiteter Prompt mit Anti-Halluzinations-Constraints und Persona-basierter Dramaturgie.

---

## Problem-Analyse

Der Agent liefert zu generische, tonalitätsmässig schwankende Wirklichkeiten, weil:

1. **5 bereits vorhandene DB-Felder werden verschluckt** — `product.description`, `targetAudience.role`, `targetAudience.age_group`, `targetAudience.description`, `speech_type.label()/category()` existieren, werden aber nicht an die KI übergeben.
2. **Kein Anrede-Stil definiert** — die KI schwankt zwischen Du/Sie.
3. **Der Prompt hat keine Negativ-Constraints** — die KI weiss nicht, was sie NICHT darf. Keine Anti-Halluzinations-Regeln.
4. **Dramaturgie referenziert nicht auf Persona-Daten** — "leichtes Ja → tieferes Ja" steht da, aber ohne Bezug zu Rolle, Alter, oder Belief-Scope.
5. **Theorie-Block ist zu lang** — die KI braucht Handlungsanweisungen, kein Essay über Weltmodelle.

---

## Änderungen

### 1. Neues Enum: `Formality`

**Datei:** `app/Enums/Formality.php`

```php
enum Formality: string
{
    case Sie = 'sie';  // Formell
    case Du = 'du';    // Informell

    public function label(): string
    {
        return match ($this) {
            self::Sie => 'Sie (formell)',
            self::Du => 'Du (informell)',
        };
    }

    public function promptInstruction(): string
    {
        return match ($this) {
            self::Sie => 'Verwende ausschliesslich die Sie-Form. Sprich den Kunden mit "Sie" und "Ihnen" an.',
            self::Du => 'Verwende ausschliesslich die Du-Form. Sprich den Kunden mit "du" und "dir" an.',
        };
    }
}
```

### 2. Migration: `formality` auf `scripts` Tabelle

Neue Spalte `formality` (string, default `'sie'`) auf der `scripts` Tabelle.

### 3. Script Model

`formality` zu `$fillable` hinzufügen, Cast auf `Formality` Enum.

### 4. Erweiterter `scriptContext()` in `StageAgent.php`

Die Methode wird erweitert um alle verschluckten Felder:

```php
protected function scriptContext(): string
{
    $beliefs = $this->script->beliefs->groupBy('scope');
    $audience = $this->script->targetAudience;

    return implode("\n", array_filter([
        "- Branche: {$this->script->industry->name}",
        "- Produkt/Dienstleistung: {$this->script->product?->name}",
        $this->script->product?->description
            ? "- Produktbeschreibung: {$this->script->product->description}"
            : null,
        "- Gesprächstyp: {$this->script->speech_type->label()}",
        "- Gesprächskategorie: {$this->script->speech_type->category()}",
        "- Anrede: {$this->script->formality->label()}",
        "- Zielgruppe: {$audience?->name}",
        $audience?->role
            ? "- Rolle: {$audience->role->label()}"
            : null,
        $audience?->age_group
            ? "- Altersgruppe: {$audience->age_group->label()}"
            : null,
        $audience?->description
            ? "- Persona: {$audience->description}"
            : null,
        '',
        'Allgemeine Verkaufer-Vorbehalte:',
        $this->formatBeliefs($beliefs->get(BeliefScope::General->value, collect())),
        '',
        "Branchenspezifische Kundenbedenken ({$this->script->industry->name}):",
        $this->formatBeliefs($beliefs->get(BeliefScope::Industry->value, collect())),
        '',
        "Produktspezifische Kundenbedenken ({$this->script->product?->name}):",
        $this->formatBeliefs($beliefs->get(BeliefScope::Product->value, collect())),
    ]));
}
```

### 5. Prompt-Rewrite: `Stage01WarmUpAgent::instructions()`

Der neue Prompt folgt der **Constraints-before-Freedom** Architektur mit 8 Blöcken:

#### Block 1 — Rolle (gekürzt)
Experte für kybernetische Verkaufstechnik, Stufe 1 Aufwärmphase. Kurze Rollenbeschreibung, kein Theorie-Essay. Max 3 Sätze.

#### Block 2 — VERBOTE (Anti-Halluzinations-Firewall) ← NEU
- Keine konkreten Zahlen, Statistiken oder Fakten erfinden
- Keine Produkteigenschaften nennen, die nicht in der Produktbeschreibung stehen
- Keine Branchen-Details erfinden, die nicht aus den Beliefs ableitbar sind
- NUR bereitgestellten Kontext verwenden — bei unzureichendem Kontext allgemeiner formulieren statt erfinden
- Anrede-Form NICHT wechseln
- KEINE Floskeln wie "in der heutigen Zeit" oder "wie Sie sicherlich wissen"

#### Block 3 — Kontext
`{$context}` — der erweiterte scriptContext() String

#### Block 4 — Aufgabe
"Generiere genau {N} unbestreitbare Wirklichkeiten" — bleibt gleich

#### Block 5 — Syntax-Formel A+B+C+D
Bestehende Tabelle + neue Kontext-Regeln:
- Teil C MUSS sich direkt aus einem bereitgestellten Belief ableiten
- Teil A anpassen an Anrede-Stil und Altersgruppe
- Teil B muss zur Rolle der Zielgruppe passen

#### Block 6 — Dramaturgie mit Persona-Referenz ← NEU
Steigerung referenziert explizit auf Belief-Scopes + Persona:
1. Leichtes Ja → ALLGEMEINER Belief, Einstieg passend zu Rolle + Altersgruppe
2. Tieferes Ja → BRANCHENSPEZIFISCHER Belief, Erfahrung passend zur Persona-Beschreibung
3. Verbindendes Ja → PRODUKTSPEZIFISCHER Belief, emotionale Brücke zum Produkt

#### Block 7 — Qualitätsregeln (verschärft)
Bestehende Regeln + neue:
- Jede Wirklichkeit einem ANDEREN Belief zuordnen
- Sprache passend zur Altersgruppe
- Bei Telefon: kürzer und direkter als bei POS
- Gesprochenes Deutsch, natürlich, fliessend

#### Block 8 — Länge
`{$this->exampleSize->promptInstruction()}`

### 6. Frontend: Anrede-Feld im Create-Formular

Neues `flux:radio.group` mit `variant="segmented"` in Section 4 (Zielgruppe/Persona), direkt unter dem Zielgruppe-Select. Zwei Optionen: "Sie (formell)" und "Du (informell)", Default "Sie".

### 7. Livewire: Create Component

Neues Property `formality = 'sie'`, Validation Rule `'in:sie,du'`, in `generate()` ans Script Model durchreichen.

---

## Was NICHT geändert wird

- `messages()` / Few-Shot-Examples — Qualität bestätigt
- `schema()` — Ausgabeformat bleibt gleich
- `ScriptOrchestratorAgent.php` — keine Änderung
- `GenerateScriptStage.php` — keine Änderung
- Kein Multi-Pass, kein zweiter Agent

---

## Dateien-Übersicht

| Datei | Änderung |
|-------|----------|
| `app/Enums/Formality.php` | NEU — Enum für Anrede-Stil |
| `database/migrations/..._add_formality_to_scripts.php` | NEU — Migration |
| `app/Models/Script.php` | EDIT — formality in fillable + cast |
| `app/Ai/Agents/StageAgent.php` | EDIT — scriptContext() erweitern |
| `app/Ai/Agents/Stage01WarmUpAgent.php` | EDIT — instructions() komplett neu |
| `resources/views/livewire/scripts/create.blade.php` | EDIT — Anrede Radio-Feld |
| `app/Livewire/Scripts/Create.php` | EDIT — formality Property + Validation |

---

## Erwarteter Impact

- **Anti-Halluzination:** Explizite Verbote verhindern, dass die KI Fakten erfindet. Kontext-Reichhaltigkeit gibt der KI genug Material, sodass sie nicht erfinden MUSS.
- **Tonalität:** Anrede-Feld + Altersgruppe + Persona-Beschreibung geben der KI klare Leitplanken für die Sprache.
- **Abstimmung:** Dramaturgie-Anweisung mappt explizit Belief-Scopes auf die emotionale Steigerung — die KI weiss jetzt, WELCHER Belief wo hingehört.
- **Generik eliminiert:** Rolle (Entscheider/Beeinflusser) und Gesprächskategorie (Telefon/POS) erzwingen spezifische Formulierungen.
