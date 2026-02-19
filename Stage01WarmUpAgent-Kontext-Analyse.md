# Stage01WarmUpAgent — Kontext-Analyse

## 1. Was der Agent JETZT erhält

Die Methode `scriptContext()` in `StageAgent.php` baut folgenden String zusammen und übergibt ihn an die KI:

```
- Branche: Versicherung
- Produkt/Dienstleistung: Lebensversicherung
- Zielgruppe: Geschäftsführer KMU
- Gesprächstyp: termine_neukunden

Allgemeine Verkäufer-Vorbehalte:
1. Verkäufer wollen nur abschliessen
2. Zu teuer für das was man bekommt

Branchenspezifische Kundenbedenken (Versicherung):
1. Versicherungen zahlen eh nie wenn man sie braucht

Produktspezifische Kundenbedenken (Lebensversicherung):
1. Lebensversicherung lohnt sich nicht mehr
```

### Zusammenfassung: 6 Datenfelder

| # | Feld | Quelle | Tiefe |
|---|------|--------|-------|
| 1 | **Branche** | `industry.name` | Nur der Name — z.B. "Versicherung" |
| 2 | **Produkt** | `product.name` | Nur der Name — z.B. "Lebensversicherung" |
| 3 | **Zielgruppe** | `targetAudience.name` | Nur der Name — z.B. "Geschäftsführer KMU" |
| 4 | **Gesprächstyp** | `speech_type.value` | Enum-Value — z.B. "termine_neukunden" |
| 5 | **Beliefs (allgemein)** | `beliefs` (scope=general) | Nur der Text-String |
| 6 | **Beliefs (branchen/produkt)** | `beliefs` (scope=industry/product) | Nur der Text-String |

### Was NICHT übergeben wird (obwohl es in der DB existiert)

- `product.description` — Produktbeschreibung existiert im Model, wird ignoriert
- `targetAudience.role` — Entscheider / Beeinflusser / Nutzer — wird ignoriert
- `targetAudience.age_group` — Altersgruppe 18-29, 30-39 etc. — wird ignoriert
- `targetAudience.description` — Freitext-Beschreibung der Persona — wird ignoriert
- `speech_type.label()` — Menschenlesbare Bezeichnung wie "Termine mit Neukunden vereinbaren" — stattdessen wird nur der technische Enum-Value übergeben


---

## 2. Warum das NICHT REICHT für messerscharfe Wirklichkeiten

### Problem 1: Die Zielgruppe ist ein blinder Fleck

Der Agent bekommt nur `"Geschäftsführer KMU"` — einen Namen. Aber um eine Wirklichkeit zu formulieren, die den Kunden trifft wie ein Pfeil, muss die KI wissen:

- **Rolle**: Ist das ein Entscheider, der das Budget kontrolliert? Oder ein Beeinflusser, der intern kämpfen muss? Die Ängste und Glaubenssätze sind völlig verschieden.
- **Altersgruppe**: Ein 28-jähriger Startup-Gründer hat andere Lebenserfahrungen als ein 55-jähriger Familienunternehmer. Die Sprache, die Metaphern, die Referenzpunkte — alles anders.
- **Persona-Beschreibung**: "Konservativer Entscheider, skeptisch gegenüber Neuem" — das ist Gold für die KI. Damit kann sie Wirklichkeiten formulieren, die genau diese Skepsis aufgreifen.

**Ohne diese Daten generiert die KI generische Sätze**, die auf jeden passen — und darum niemanden wirklich treffen.

### Problem 2: Das Produkt ist nur ein Name

`"Lebensversicherung"` sagt der KI nichts über den Nutzwert, die typischen Einwände, die emotionale Bedeutung. Die `product.description` existiert in der DB, wird aber nicht übergeben.

### Problem 3: Der Gesprächstyp ist ein technischer Slug

`"termine_neukunden"` statt `"Termine mit Neukunden vereinbaren"` — die KI muss raten, was das bedeutet. Das Label wäre sofort verständlich.

### Problem 4: Kein Kontext zur Gesprächssituation

Die KI weiss nicht:
- **Telefon oder POS?** — Am Telefon hat man 30 Sekunden. Am POS steht der Kunde vor einem. Die Wirklichkeit muss komplett anders klingen.
- **Kaltakquise oder Empfehlung?** — Bei Kaltakquise muss die erste Wirklichkeit besonders weich sein. Bei einer Empfehlung kann man schneller tiefer gehen.

### Problem 5: Beliefs ohne Gewichtung oder Zusammenhang

Die Beliefs kommen als flache Liste. Die KI weiss nicht:
- Welcher Belief ist der stärkste Schmerz?
- Welche Beliefs hängen zusammen?
- In welcher Reihenfolge sollten sie adressiert werden?

Die Dramaturgie-Anweisung im Prompt sagt zwar "leichtes Ja → tieferes Ja → verbindendes Ja", aber die KI hat keine Basis um zu entscheiden, WELCHER Belief leicht ist und welcher tief.


---

## 3. Was der Agent BRAUCHEN WÜRDE

### Erweiterter Kontext — Vorschlag für `scriptContext()`

```
- Branche: Versicherung
- Produkt/Dienstleistung: Lebensversicherung
- Produktbeschreibung: Kapitalbildende Lebensversicherung mit Garantiezins für private Altersvorsorge
- Gesprächstyp: Termine mit Neukunden vereinbaren
- Gesprächskategorie: Telefon
- Zielgruppe: Geschäftsführer KMU
- Rolle der Zielgruppe: Entscheider (trifft die finale Kaufentscheidung)
- Altersgruppe: 40-49
- Persona-Beschreibung: Konservativer Entscheider, skeptisch gegenüber Neuem, legt Wert auf Sicherheit und Beständigkeit

Allgemeine Verkäufer-Vorbehalte:
1. Verkäufer wollen nur abschliessen
2. Zu teuer für das was man bekommt

Branchenspezifische Kundenbedenken (Versicherung):
1. Versicherungen zahlen eh nie wenn man sie braucht

Produktspezifische Kundenbedenken (Lebensversicherung):
1. Lebensversicherung lohnt sich nicht mehr
```

### Konkret: Diese Felder müssen in `scriptContext()` ergänzt werden

| # | Feld | Woher | Warum kritisch |
|---|------|-------|----------------|
| 1 | `product.description` | Bereits in DB | Gibt der KI Verständnis für den Nutzwert — verhindert Halluzination |
| 2 | `targetAudience.role` | Bereits in DB | Entscheider vs. Beeinflusser ändert die gesamte Tonalität |
| 3 | `targetAudience.age_group` | Bereits in DB | Bestimmt Sprache, Metaphern, Lebenserfahrungen |
| 4 | `targetAudience.description` | Bereits in DB | Die Persona-Beschreibung ist der stärkste Kontext-Hebel |
| 5 | `speech_type.label()` | Bereits im Enum | Menschenlesbarer Gesprächstyp statt technischem Slug |
| 6 | `speech_type.category()` | Bereits im Enum | Telefon vs. POS — fundamental andere Gesprächsdynamik |


---

## 4. Auswirkung auf die Abstimmung der 2-3-4 Wirklichkeiten

### Aktuelles Problem

Die Prompt-Anweisung sagt: "Leichtes Ja → Tieferes Ja → Verbindendes Ja". Aber ohne Kontext über die Persona kann die KI nicht beurteilen:

- Was ist für einen **55-jährigen konservativen Entscheider** ein "leichtes Ja"?
- Was ist für einen **28-jährigen Startup-Gründer** ein "tieferes Ja"?

Die Antwort ist komplett verschieden — aber die KI bekommt für beide nur `"Geschäftsführer KMU"`.

### Lösung: Persona-Kontext ermöglicht Abstimmung

Wenn die KI weiss: **Entscheider, 40-49, konservativ, skeptisch** — dann kann sie:

1. **Wirklichkeit 1 (leicht)**: Auf die allgemeine Skepsis eingehen ("Vermutlich haben Sie schon erlebt, dass...")
2. **Wirklichkeit 2 (tiefer)**: Den branchenspezifischen Schmerz aufgreifen, passend zur Altersgruppe ("Gerade als jemand, der seit Jahren...")
3. **Wirklichkeit 3 (verbindend)**: Die emotionale Brücke bauen, die zur Rolle passt ("Als Entscheider wissen Sie...")

Ohne diese Daten sind die 3 Wirklichkeiten wie 3 einzelne Pfeile ins Blaue — statt eines abgestimmten Dreier-Volleys auf dasselbe Ziel.


---

## 5. Code-Änderung: Erweiterte `scriptContext()`

Die nötige Änderung betrifft **eine einzige Methode** in `StageAgent.php`:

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
        "- Zielgruppe: {$audience?->name}",
        $audience?->role
            ? "- Rolle der Zielgruppe: {$audience->role->label()}"
            : null,
        $audience?->age_group
            ? "- Altersgruppe: {$audience->age_group->label()}"
            : null,
        $audience?->description
            ? "- Persona-Beschreibung: {$audience->description}"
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

### Aufwand: Minimal — Wirkung: Maximal

- **Keine neuen DB-Felder** — alles existiert bereits
- **Keine Migration** — die Daten werden schon erfasst im Create-Formular
- **Keine Frontend-Änderung** — der User gibt diese Daten bereits ein
- **Eine Methode ändern** — `scriptContext()` in `StageAgent.php`
