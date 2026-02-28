# Analyse: Livewire Create-Komponente (Scripts\Create)

**Datei:** `app/Livewire/Scripts/Create.php`
**View:** `resources/views/livewire/scripts/create.blade.php`
**Zweck:** Formular zur Erstellung eines neuen KI-generierten Verkaufsscripts

---

## 1. Formularfelder-Inventar

### 1.1 Hauptfelder (direkt am Script gespeichert)

| Feld | Typ | Standardwert | Pflicht | Zweck |
|------|-----|-------------|---------|-------|
| `name` | `string` | `''` | Ja | Script-Name, z.B. "Mein Versicherungs-Script" |
| `speechCategory` | `string` | `'telefon'` | Nein (kein DB-Feld) | Steuervariable: filtert die verfuegbaren `SpeechType`-Werte nach Kategorie (telefon/pos) |
| `speechType` | `?string` | `null` | Ja | Art des Verkaufsgespraeches (Enum `SpeechType`) |
| `industryId` | `?int` | `null` | Ja | Fremdschluessel auf `industries.id` |
| `productId` | `?int` | `null` | Ja | Fremdschluessel auf `products.id` |
| `targetAudienceId` | `?int` | `null` | Ja | Fremdschluessel auf `target_audiences.id` |
| `formality` | `string` | `'sie'` | Ja | Anrede (Enum `Formality`: sie/du) |
| `customerMood` | `string` | `'skeptisch'` | Ja | Emotionaler Zustand des Kunden (Enum `CustomerMood`) |
| `salesTone` | `string` | `'balanced'` | Ja | Verkaufs-Tonalitaet (Enum `SalesTone`) |
| `fuchsIntensity` | `int` | `3` | Ja | Psychologische Verdichtungsstufe (1-5) |
| `selectedBeliefIds` | `array<int>` | `[]` | Ja (min:1) | IDs der ausgewaehlten Glaubenssaetze |
| `exampleCount` | `int` | `3` | Ja | Anzahl Wirklichkeiten pro Stage (2-4) |
| `aiProvider` | `?string` | per `AiProviderService::getDefault()` | Nein (nullable) | KI-Provider-Slug (z.B. 'deepseek', 'openai') |
| `aiModel` | `?string` | per `AiProviderService::getDefault()` | Nein (nullable) | KI-Modell-Slug |

### 1.2 Inline-Erstellungsfelder (temporaer, nicht am Script gespeichert)

| Feld | Typ | Standardwert | Zweck |
|------|-----|-------------|-------|
| `newIndustryName` | `string` | `''` | Name fuer neue Branche (Modal) |
| `newProductName` | `string` | `''` | Name fuer neues Produkt (Modal) |
| `newProductDescription` | `string` | `''` | Beschreibung fuer neues Produkt (Modal, optional) |
| `newTargetAudienceName` | `string` | `''` | Name fuer neue Zielgruppe (Modal) |
| `newTargetAudienceRole` | `string` | `'entscheider'` | Rolle der neuen Zielgruppe (entscheider/beeinflusser/nutzer) |
| `newTargetAudienceAgeGroup` | `string` | `'30-39'` | Altersgruppe der neuen Zielgruppe |
| `newTargetAudienceDescription` | `string` | `''` | Beschreibung der neuen Zielgruppe (optional) |
| `newBeliefText` | `string` | `''` | Text fuer neuen Glaubenssatz (Modal) |
| `newBeliefScope` | `string` | `'general'` | Scope des neuen Glaubenssatzes (general/industry/product) |
| `newBeliefReframeLogic` | `string` | `''` | Positive Reframe-Logik (optional, kann von KI vorgeschlagen werden) |

---

## 2. Computed Properties

### 2.1 `availableProviders(): array<string, string>`

- **Query-Logik:** Laedt alle aktiven `AiProviderSetting`-Eintraege aus der DB (`is_enabled = true`), filtert auf solche mit konfiguriertem API-Key, mappt zu `[slug => label]`.
- **Fallback:** Wenn keine Provider aktiv sind, wird der Config-Default (`ai.default`, Standard: 'deepseek') als einziger Provider zurueckgegeben.
- **Invalidierung:** Wird nicht explizit invalidiert -- Livewire cached den Wert pro Request. Aendert sich nur bei Page-Reload.

### 2.2 `availableModels(): array<string, string>`

- **Query-Logik:** Laedt Modelle aus der Config fuer den aktuell gewaehlten `aiProvider` via `AiProviderService::getModelsForProvider()`. Mappt zu `[slug => label]`.
- **Abhaengigkeit:** `$this->aiProvider` -- wenn `null`, wird leeres Array zurueckgegeben.
- **Invalidierung:** Explizit via `unset($this->availableModels)` in `updatedAiProvider()`.

### 2.3 `industries(): Collection<Industry>`

- **Query-Logik:** `Industry::availableFor(Auth::user())->orderBy('name')->get()`
- **Scope `availableFor`:** Filtert auf Industries die dem User gehoeren oder global verfuegbar sind.
- **Invalidierung:** Explizit via `unset($this->industries)` in `createIndustry()`.

### 2.4 `products(): Collection<Product>`

- **Query-Logik:** `Product::availableFor(Auth::user())->forIndustry($this->industryId)->orderBy('name')->get()`
- **Abhaengigkeit:** `$this->industryId` -- wenn `null`, wird leere Collection zurueckgegeben.
- **Invalidierung:** Explizit via `unset($this->products)` in `updatedIndustryId()` und `createProduct()`.

### 2.5 `targetAudiences(): Collection<TargetAudience>`

- **Query-Logik:** `TargetAudience::availableFor(Auth::user())->orderBy('name')->get()`
- **Invalidierung:** Explizit via `unset($this->targetAudiences)` in `createTargetAudience()`.

### 2.6 `generalBeliefs(): Collection<Belief>`

- **Query-Logik:** `Belief::availableFor(Auth::user())->general()->orderBy('text')->get()`
- **Scope `general()`:** Filtert auf `scope = 'general'`.
- **Invalidierung:** Explizit via `unset($this->generalBeliefs)` in `createBelief()` wenn Scope = General.

### 2.7 `industryBeliefs(): Collection<Belief>`

- **Query-Logik:** `Belief::availableFor(Auth::user())->forIndustry($this->industryId)->orderBy('text')->get()`
- **Abhaengigkeit:** `$this->industryId` -- wenn `null`, leere Collection.
- **Invalidierung:** Explizit via `unset($this->industryBeliefs)` in `updatedIndustryId()` und `createBelief()` wenn Scope = Industry.

### 2.8 `productBeliefs(): Collection<Belief>`

- **Query-Logik:** `Belief::availableFor(Auth::user())->forProduct($this->productId)->orderBy('text')->get()`
- **Abhaengigkeit:** `$this->productId` -- wenn `null`, leere Collection.
- **Invalidierung:** Explizit via `unset($this->productBeliefs)` in `updatedProductId()`, `updatedIndustryId()` und `createBelief()` wenn Scope = Product.

---

## 3. Updated-Hooks (Reaktivitaetskette)

### 3.1 `updatedIndustryId()` -- Branche aendert sich

**Trigger:** User waehlt neue Branche im Dropdown (`wire:model.live="industryId"`).

**Kaskade:**
1. `$this->productId = null` -- Produkt wird zurueckgesetzt (Produkte sind branchenabhaengig).
2. `unset($this->products)` -- Products-Computed-Property wird invalidiert, damit neue Produkte fuer die neue Branche geladen werden.
3. **Belief-Bereinigung:** Nur allgemeine (general) Beliefs bleiben erhalten. Branchen- und Produkt-Beliefs der alten Branche werden aus `selectedBeliefIds` entfernt:
   - Laedt alle General-Belief-IDs des Users
   - Filtert `selectedBeliefIds` so, dass nur General-IDs uebrig bleiben
4. `unset($this->industryBeliefs)` -- Branchen-Beliefs werden neu geladen.
5. `unset($this->productBeliefs)` -- Produkt-Beliefs werden neu geladen (jetzt leer, da productId = null).

**Seiteneffekt:** Produkt-Dropdown wird deaktiviert, bis neue Branche gewaehlt wird. Branchen- und Produkt-Belief-Chips verschwinden aus der View.

### 3.2 `updatedProductId()` -- Produkt aendert sich

**Trigger:** User waehlt neues Produkt im Dropdown (`wire:model="productId"`). **Hinweis:** Kein `.live` -- wird erst bei Blur/Submit ausgeloest.

**Kaskade:**
1. Laedt die aktuellen `productBeliefs` (vor Invalidierung).
2. Entfernt alle Produkt-Belief-IDs aus `selectedBeliefIds` -- d.h. Beliefs des ALTEN Produkts werden abgewaehlt.
3. `unset($this->productBeliefs)` -- Produkt-Beliefs werden fuer neues Produkt neu geladen.

**Hinweis:** General- und Industry-Beliefs bleiben erhalten.

### 3.3 `updatedSpeechCategory()` -- Gespraechsart aendert sich

**Trigger:** User wechselt zwischen "Telefon" und "POS" (`wire:model.live="speechCategory"`).

**Kaskade:**
1. `$this->speechType = null` -- SpeechType wird zurueckgesetzt, da die Leitfaden-Optionen kategorieabhaengig sind.

**Seiteneffekt:** Die `SpeechType::forCategory()` Methode in der View rendert neue Radio-Buttons. User muss einen neuen Leitfaden waehlen.

### 3.4 `updatedAiProvider()` -- KI-Provider aendert sich

**Trigger:** User waehlt anderen Provider (`wire:model.live="aiProvider"`).

**Kaskade:**
1. `$this->aiModel = null` -- Modell wird zurueckgesetzt (Modelle sind providerabhaengig).
2. `unset($this->availableModels)` -- Modell-Liste wird fuer neuen Provider neu geladen.

**Seiteneffekt:** Model-Dropdown zeigt neue Optionen. User muss Modell neu waehlen (oder keins waehlen, da nullable).

---

## 4. Inline-Erstellungsfunktionen

### 4.1 `createIndustry()`

**Modal:** `create-industry`
**Validierung:**
- `newIndustryName`: required, string, max:255

**Logik:**
1. Validiert den Namen.
2. `Industry::firstOrCreate()` mit `name` + `user_id` als Eindeutigkeitskriterium.
3. Setzt `industryId` auf die neue/gefundene Industry-ID.
4. Leert `newIndustryName`.
5. Invalidiert `$this->industries` (Computed Property).
6. Schliesst das Modal.

**Hinweis:** Loest NICHT `updatedIndustryId()` aus, da die Zuweisung programmatisch erfolgt (nicht via Wire-Model-Binding).

### 4.2 `createProduct()`

**Modal:** `create-product`
**Validierung:**
- `newProductName`: required, string, max:255
- `newProductDescription`: nullable, string, max:1000

**Logik:**
1. Validiert Name und Beschreibung.
2. `Product::firstOrCreate()` mit `name` + `industry_id` + `user_id` als Eindeutigkeitskriterium.
3. Setzt `productId` auf die neue/gefundene Product-ID.
4. Leert Formularfelder.
5. Invalidiert `$this->products`.
6. Schliesst das Modal.

**Voraussetzung:** `industryId` muss gesetzt sein (Button "Neues Produkt erstellen" erscheint nur wenn `$industryId` truthy ist).

### 4.3 `createTargetAudience()`

**Modal:** `create-target-audience`
**Validierung:**
- `newTargetAudienceName`: required, string, max:255
- `newTargetAudienceRole`: required, string, in:entscheider,beeinflusser,nutzer
- `newTargetAudienceAgeGroup`: required, string, in:18-29,30-39,40-49,50-59,60+
- `newTargetAudienceDescription`: nullable, string, max:1000

**Logik:**
1. Validiert alle Felder.
2. `TargetAudience::firstOrCreate()` mit `name` + `user_id` als Eindeutigkeitskriterium.
3. Setzt `targetAudienceId` auf die neue/gefundene ID.
4. Leert alle Formularfelder und setzt Defaults zurueck.
5. Invalidiert `$this->targetAudiences`.
6. Schliesst das Modal.

### 4.4 `createBelief()`

**Modal:** `create-belief`
**Validierung:**
- `newBeliefText`: required, string, max:500

**Logik:**
1. Validiert den Text.
2. Bestimmt den `BeliefScope` aus `newBeliefScope`.
3. Mappt den Scope auf eine `PsychologicalLayer` via `mapScopeToLayer()`:
   - `General` → `Environment` (Umwelt)
   - `Industry` → `Experience` (Erfahrung)
   - `Product` → `Values` (Werte)
4. Erstellt den Belief mit:
   - `text`, `scope`, `psychological_layer`
   - `positive_reframe_logic` (wenn vorhanden)
   - `industry_id` (wenn Scope = Industry oder Product)
   - `product_id` (wenn Scope = Product)
   - `user_id` (aktueller User)
5. Fuegt die neue Belief-ID zu `selectedBeliefIds` hinzu (automatisch ausgewaehlt).
6. Leert alle Formularfelder.
7. Invalidiert die passende Beliefs-Computed-Property je nach Scope.
8. Schliesst das Modal.

**Besonderheit:** Der `newBeliefScope` wird beim Klick auf "+ Eigenen hinzufuegen" im `belief-chips` Blade-Component per `$set('newBeliefScope', ...)` auf den jeweiligen Scope (general/industry/product) vorgesetzt.

### 4.5 `suggestReframeLogic()` -- KI-Vorschlag fuer Reframe-Logik

**Validierung:**
- `newBeliefText`: required, string, min:5

**Logik:**
1. Validiert, dass ein Belief-Text vorhanden ist (mind. 5 Zeichen).
2. Erstellt eine neue `ReframeLogicAgent`-Instanz mit dem Belief-Text.
3. Ruft `$agent->prompt($this->newBeliefText)` auf -- synchroner KI-Aufruf.
4. Setzt `newBeliefReframeLogic` auf den `suggestion`-Wert der KI-Antwort.

**ReframeLogicAgent-Details:**
- Implementiert `Agent`, `Conversational`, `HasStructuredOutput` (Laravel AI).
- Temperature: 0.3, Timeout: 30s.
- Nutzt Few-Shot-Prompting mit 3 Beispielen (Umwelt/Prozess/Identitaetsebene).
- Strukturierter Output mit Schema: `belief_kern`, `gegenteil`, `naturgesetz_prinzip`, `suggestion`.
- Die `suggestion` wird als Reframe-Logik verwendet.
- Kernprinzip: "Abstraktions-Lift" -- von Problem-Ebene auf Werte-Ebene. Erickson'sche Nominalisierungen statt konkreter Features.

---

## 5. Die `generate()` Methode (Kernfunktion)

### 5.1 Validierungsregeln

```php
'name'              => ['required', 'string', 'max:255'],
'speechType'        => ['required', 'string', Rule::enum(SpeechType::class)],
'formality'         => ['required', 'string', Rule::enum(Formality::class)],
'customerMood'      => ['required', 'string', Rule::enum(CustomerMood::class)],
'salesTone'         => ['required', 'string', Rule::enum(SalesTone::class)],
'fuchsIntensity'    => ['required', 'integer', 'min:1', 'max:5'],
'industryId'        => ['required', 'integer', 'exists:industries,id'],
'productId'         => ['required', 'integer', 'exists:products,id'],
'targetAudienceId'  => ['required', 'integer', 'exists:target_audiences,id'],
'selectedBeliefIds' => ['required', 'array', 'min:1'],
'selectedBeliefIds.*' => ['integer', 'exists:beliefs,id'],
'exampleCount'      => ['required', 'integer', 'min:2', 'max:4'],
'aiProvider'        => ['nullable', 'string'],
'aiModel'           => ['nullable', 'string'],
```

**Pflichtfelder:** Alle ausser `aiProvider` und `aiModel` sind Pflicht. Mindestens 1 Belief muss ausgewaehlt sein.

### 5.2 Script-Erstellung

1. Erstellt das Script ueber die User-Relation `Auth::user()->scripts()->create(...)` mit:
   - `name`, `speech_type`, `formality`, `customer_mood`, `sales_tone`, `fuchs_intensity`
   - `industry_id`, `product_id`, `target_audience_id`
   - `status` = `ScriptStatus::Generating`
   - `ai_provider` = gewaehlter Provider oder Config-Default
   - `ai_model` = gewaehltes Modell (kann null sein)

### 5.3 Belief-Sync

```php
$script->beliefs()->sync($validated['selectedBeliefIds']);
```

Synchronisiert die Pivot-Tabelle `belief_script` mit den ausgewaehlten Belief-IDs.

### 5.4 Stage-Erstellung (Stufe 1)

```php
$stage = $script->stages()->create([
    'stage_number' => 1,
    'name'         => 'Aufwaermphase und Vertrauensaufbau',
    'status'       => StageStatus::Generating,
    'example_count' => $validated['exampleCount'],
]);
```

Erstellt die erste Stage (Stufe 1) mit dem festen Namen "Aufwaermphase und Vertrauensaufbau" und dem Status `Generating`.

### 5.5 Job-Dispatch

```php
GenerateScriptStage::dispatch($stage);
```

Dispatched den `GenerateScriptStage`-Job asynchron in die Queue. Der Job uebernimmt die KI-Generierung der Stage-Inhalte.

### 5.6 Redirect

```php
$this->redirect(route('scripts.show', $script), navigate: true);
```

Leitet zur Script-Detail-Seite weiter (mit Livewire Navigation / SPA-Modus).

---

## 6. Abhaengigkeitsdiagramm

### 6.1 Feldabhaengigkeiten

```
speechCategory ──────→ speechType (Reset auf null bei Aenderung)
                        │
                        └─ SpeechType::forCategory() filtert verfuegbare Optionen

industryId ──────────→ productId (Reset auf null bei Aenderung)
    │                   │
    │                   └─→ productBeliefs (Computed, abhaengig von productId)
    │                        │
    │                        └─→ selectedBeliefIds (Produkt-Beliefs entfernt bei Produkt-Wechsel)
    │
    ├─→ products (Computed, abhaengig von industryId)
    │
    ├─→ industryBeliefs (Computed, abhaengig von industryId)
    │
    └─→ selectedBeliefIds (Nur General-Beliefs bleiben bei Branchen-Wechsel)

aiProvider ──────────→ aiModel (Reset auf null bei Aenderung)
    │
    └─→ availableModels (Computed, abhaengig von aiProvider)
```

### 6.2 Pflicht-Reihenfolge der Dateneingabe

1. **Script-Name** (`name`) -- unabhaengig, jederzeit.
2. **Gespraechsart** (`speechCategory`) -- muss vor SpeechType gewaehlt werden.
3. **Leitfaden** (`speechType`) -- abhaengig von speechCategory.
4. **Branche** (`industryId`) -- muss vor Produkt gewaehlt werden.
5. **Produkt** (`productId`) -- abhaengig von industryId (Dropdown deaktiviert ohne Branche).
6. **Zielgruppe** (`targetAudienceId`) -- unabhaengig.
7. **Anrede** (`formality`) -- unabhaengig, Standard: 'sie'.
8. **Kundenstimmung** (`customerMood`) -- unabhaengig, Standard: 'skeptisch'.
9. **Tonalitaet** (`salesTone`) -- unabhaengig, Standard: 'balanced'.
10. **Fuchs-Intensitaet** (`fuchsIntensity`) -- unabhaengig, Standard: 3.
11. **Glaubenssaetze** (`selectedBeliefIds`) -- mind. 1 muss gewaehlt sein. Branchen- und Produkt-Beliefs erscheinen nur wenn die jeweilige Entitaet gewaehlt ist.
12. **KI-Einstellungen** (`aiProvider`, `aiModel`, `exampleCount`) -- optional, Defaults vorhanden.

### 6.3 Kaskaden-Zusammenfassung

| Ausloeser | Betroffene Felder/Properties | Art |
|-----------|------------------------------|-----|
| `speechCategory` aendert sich | `speechType` = null | Reset |
| `industryId` aendert sich | `productId` = null, `selectedBeliefIds` nur General, Products/IndustryBeliefs/ProductBeliefs invalidiert | Reset + Filter + Invalidierung |
| `productId` aendert sich | `selectedBeliefIds` ohne alte Produkt-Beliefs, ProductBeliefs invalidiert | Filter + Invalidierung |
| `aiProvider` aendert sich | `aiModel` = null, AvailableModels invalidiert | Reset + Invalidierung |
| `createIndustry()` | `industryId` gesetzt, Industries invalidiert | Zuweisung |
| `createProduct()` | `productId` gesetzt, Products invalidiert | Zuweisung |
| `createTargetAudience()` | `targetAudienceId` gesetzt, TargetAudiences invalidiert | Zuweisung |
| `createBelief()` | Neuer Belief auto-selected, entsprechende Beliefs-Property invalidiert | Zuweisung + Invalidierung |

---

## 7. View-Struktur (8 Sektionen)

| Sektion | Ueberschrift | Felder |
|---------|-------------|--------|
| 1 | Script benennen | `name` |
| 2 | Leitfaden waehlen | `speechCategory`, `speechType` |
| 3 | Branche & Produkt | `industryId`, `productId` |
| 4 | Zielgruppe / Persona | `targetAudienceId`, `formality`, `customerMood` |
| 5 | Verkaufs-Tonalitaet | `salesTone` |
| 6 | Fuchs-Intensitaet | `fuchsIntensity` |
| 7 | Glaubenssaetze | `selectedBeliefIds` (via `belief-chips` Component) |
| 8 | Generierungseinstellungen | `aiProvider`, `aiModel`, `exampleCount` |

**4 Modals:** create-industry, create-product, create-belief, create-target-audience

---

## 8. Verwendete Enums (Referenz)

### SpeechType (10 Werte)

**Kategorie Telefon (7):**
- `termine-neukunden` -- Termine mit neuen Kunden abmachen
- `weiterempfehlungen-holen` -- Weiterempfehlungen holen
- `weiterempfehlungen-terminieren` -- Weiterempfehlungen terminieren
- `anfragen-terminieren` -- Eingehende Anfragen terminieren
- `angebote-verfolgen` -- Angebote verfolgen und zum Abschluss fuehren
- `zusatz-querverkauf` -- Termine fuer Zusatz- und Querverkaeufe abmachen
- `stornos-heilen` -- Stornos, Kuendigungen und Reklamationen heilen

**Kategorie POS (3):**
- `verkaufsleitfaden-pos` -- Verkaufsleitfaden POS
- `verkaufsleitfaden-kundenbesuch` -- Verkaufsleitfaden Kundenbesuch
- `verkaufsleitfaden-messe` -- Verkaufsleitfaden Messe & Veranstaltungen

### Formality (2 Werte)
- `sie` -- Sie (formell)
- `du` -- Du (informell)

### CustomerMood (7 Werte)
- `skeptisch`, `genervt`, `neugierig`, `gleichgueltig`, `ueberfordert`, `unter-zeitdruck`, `aufgeschlossen`
- Jeder Mood hat `label()`, `description()`, `promptInstruction()` und `hardConstraints()` (MoodConstraints mit maxWordsPerSentence, fillerWordAllowance, tonalityDirective, focusPart)

### SalesTone (4 Werte)
- `balanced` -- Ausgewogen
- `analytical` -- Analytisch (Eulen-Fuchs)
- `direct` -- Direkt (Jagd-Fuchs)
- `empathetic` -- Empathisch (Schmuser-Fuchs)
- Hat `rhythmMap()` fuer Layer-spezifische ExampleSize und `fuchsName()`

### BeliefScope (3 Werte)
- `general` -- Allgemein
- `industry` -- Branchenspezifisch
- `product` -- Produktspezifisch

### FuchsIntensitaet (5 Level)
- Level 1: Standard-KI (minimale psychologische Verdichtung)
- Level 2: Aufmerksamer Fuchs
- Level 3: Strategie-Fuchs (Default) -- Erickson'sche Nominalisierungen aktiv
- Level 4: Meister-Fuchs -- erweiterter Wortfilter
- Level 5: Radikaler Fuchs -- maximale Verdichtung, fast jedes Substantiv wird Nominalisierung

---

## 9. Scope-zu-Layer-Mapping

Die statische Methode `mapScopeToLayer()` definiert eine feste Zuordnung:

| BeliefScope | PsychologicalLayer | Bedeutung |
|-------------|-------------------|-----------|
| General | Environment (Umwelt) | Markt-Realitaeten, aeussere Umstaende -- leichtes Ja |
| Industry | Experience (Erfahrung) | Branchen-Erlebnisse, persoenliche Erfahrungen -- tieferes Ja |
| Product | Values (Werte) | Sicherheit, Interessens-Gleichlauf, innere Werte -- verbindendes Ja |

Diese Zuordnung spiegelt die psychologische Tiefe wider: Allgemeine Beliefs beruehren die Oberflaeche (Umwelt), branchenspezifische die Erfahrungsebene, und produktspezifische die tiefsten Werte.
