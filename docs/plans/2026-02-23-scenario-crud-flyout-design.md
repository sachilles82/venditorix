# Design: Szenario-CRUD im Benchmark-Create Flyout

**Datum:** 2026-02-23
**Status:** Genehmigt
**Branch:** feature/ai-quality-evaluator

## Ziel

Szenario-Parameter (Branche, Produkt, Zielgruppe, SpeechType, Formality, CustomerMood, Beliefs, etc.) sollen direkt auf der Benchmark-Create-Seite bearbeitet, kopiert und neu erstellt werden koennen — in einem Flyout-Modal von rechts.

## Ist-Zustand

- BenchmarkScenarios werden nur via Seeder erstellt (5 feste Szenarien)
- Keine CRUD-UI fuer Szenarien
- Benchmark-Create zeigt Szenario-Cards nur zur Auswahl
- Scripts/Edit hat bereits das gewuenschte Formular-Pattern (Branche, Produkt, Zielgruppe, Beliefs, etc.)

## Design-Entscheidungen

1. **Flyout-Modal** statt separater Seiten — User bleibt auf der Create-Seite
2. **In Create-Komponente integriert** statt Child-Komponente — einfacher, analog Scripts/Edit
3. **Kein Schema-Change** — BenchmarkScenario hat bereits alle noetige Felder
4. **Globale Szenarien** — kein user_id, alle Szenarien sind fuer alle sichtbar

## UI-Aenderungen

### Szenario-Cards (Benchmark-Create)

- "Neues Szenario erstellen"-Button rechts neben der Legend
- Jede Card bekommt Edit- und Copy-Buttons (kleine Icons im Card-Footer)
- Seeded-Szenarien bekommen ein "Vorlage"-Badge

### Flyout-Modal (flux:modal variant="flyout")

Heading dynamisch je nach Modus:
- "Szenario erstellen" (create)
- "Szenario bearbeiten" (edit)
- "Szenario kopieren" (copy)

Formular-Sektionen (analog Scripts/Edit):

1. **Name** — flux:input
2. **Leitfaden-Typ** — Kategorie-Auswahl (Telefon/POS) + spezifischer SpeechType
3. **Branche & Produkt** — flux:select mit "Neu erstellen"-Option (nested Modal)
4. **Zielgruppe + Anrede + Kundenstimmung** — flux:select + flux:radio.group segmented + flux:radio.group cards
5. **Glaubenssaetze** — x-belief-chips gruppiert (Allgemein/Branche/Produkt) mit "Neu erstellen"-Option
6. **Generierungseinstellungen** — Example Count + Example Size

Footer: Speichern-Button + Loeschen-Button (nur bei Edit, nicht bei Seeded)

## Komponenten-Aenderungen

### Benchmarks\Create — Neue Properties

```php
public ?string $scenarioMode = null;  // null | 'create' | 'edit' | 'copy'
public ?int $editingScenarioId = null;

// Szenario-Formularfelder
public string $scenarioName = '';
public string $speechCategory = '';
public ?string $speechType = null;
public ?int $industryId = null;
public ?int $productId = null;
public ?int $targetAudienceId = null;
public string $formality = 'sie';
public string $customerMood = 'skeptisch';
public array $selectedBeliefIds = [];
public int $exampleCount = 3;
public string $exampleSize = 'mittel';

// Inline-Create-Felder
public string $newIndustryName = '';
public string $newProductName = '';
public string $newProductDescription = '';
public string $newTargetAudienceName = '';
public string $newTargetAudienceRole = 'entscheider';
public string $newTargetAudienceAgeGroup = '30-39';
public string $newTargetAudienceDescription = '';
public string $newBeliefText = '';
public string $newBeliefScope = 'general';
```

### Benchmarks\Create — Neue Methoden

| Methode | Beschreibung |
|---------|-------------|
| `editScenario(int $id)` | Laedt Szenario in Formular, mode='edit', oeffnet Flyout |
| `copyScenario(int $id)` | Wie edit, aber mode='copy', Name="Kopie von ..." |
| `openCreateScenario()` | Leeres Formular, mode='create', oeffnet Flyout |
| `saveScenario()` | Create/Update je nach mode, synct Beliefs, schliesst Flyout |
| `deleteScenario()` | Loescht nicht-seeded Szenario (mit Bestaetigung) |
| `resetScenarioForm()` | Setzt alle Formularfelder zurueck |

### Benchmarks\Create — Computed Properties (neu)

Analog Scripts\Edit:
- `industries()` — Alle Industries
- `products()` — Products fuer gewaehlte Industry
- `targetAudiences()` — Alle TargetAudiences
- `generalBeliefs()` — Allgemeine Beliefs
- `industryBeliefs()` — Beliefs fuer gewaehlte Industry
- `productBeliefs()` — Beliefs fuer gewaehltes Product

### Benchmarks\Create — Inline-Create-Methoden

Analog Scripts\Edit:
- `createIndustry()` — Neue Branche erstellen
- `createProduct()` — Neues Produkt erstellen
- `createTargetAudience()` — Neue Zielgruppe erstellen
- `createBelief()` — Neuen Glaubenssatz erstellen
- `updatedIndustryId()` — Product/Beliefs reset bei Branchenwechsel
- `updatedProductId()` — Product-Beliefs reset bei Produktwechsel
- `toggleBelief(int $id)` — Belief an/abwaehlen

## Ablauf

```
Edit-Button → editScenario(id) → Formular befuellen → Flyout oeffnen
Copy-Button → copyScenario(id) → Formular befuellen (kein editingScenarioId) → Flyout oeffnen
Create-Button → openCreateScenario() → Leeres Formular → Flyout oeffnen
Speichern → saveScenario() → DB Create/Update + beliefs sync → Flyout schliessen → scenarios computed refresh
Loeschen → deleteScenario() → Bestaetigung → DB Delete → Flyout schliessen → scenarios refresh
```

## Nicht im Scope

- Keine Migration
- Kein user_id auf BenchmarkScenario
- Keine separaten Routes
- Keine Aenderungen am AI-Prompt-System
