# Design: Empathy-First Stage01 v4.0

**Datum:** 2026-02-26
**Branch:** `feature/stage1-empathy-fusion`
**Status:** Approved

---

## Zieldefinition

"99.99%" bedeutet in Venditorix-Logik:

1. **Empathy ist nicht optional:** Wenn eine EmpathyMap am Script haengt, MUSS Stage01 mit einem EmpathyKernel arbeiten.
2. **Reproduzierbarkeit:** Jede Stage01-Ausgabe ist tracebar auf genau Kernel-Snapshot + Beliefs + ReframeCompass + Model/Prompt-Version.
3. **Benchmark-Firewall:** Reject-Rate und Median-Quality duerfen sich bei Aenderungen nicht verschlechtern.

---

## Entscheidungen

### Kernel-Build-Strategie: D+B Hybrid

- **Immer deterministisch:** fears/longings/doubts/decision_criteria/mirror_tokens
- **Quality-Gate** prueft scene_anchors (2/2 pro Ebene, filmbare Triplets) + throughline (Dramaturgie, nicht generisch)
- **Config:** `empathy_kernel_llm_enrichment` (bool) + `empathy_kernel_llm_mode` ("fallback" | "always")
- **Default:** `true` + `"fallback"`

### Belief-Resonanz: Abgestuft (Keyword first)

- **Phase 1 (jetzt):** Gewichtetes Token-Scoring — mirror_tokens (heavy) > fears/longings/doubts (medium) > decision_criteria (light)
- **Phase 2 (spaeter):** pgvector-Embeddings wenn Embedding-Pipeline kommt
- **Phase 3 (spaeter):** LLM-Scorer nur als Tiebreaker bei score_delta < 0.05 oder score < 0.2
- **Kein Entfernen, nur Sortierung:** primary_belief (Top-1) + supporting_beliefs (Rest, top-k konfigurierbar)
- **Strategy/Interface-Pattern:** `BeliefResonanceScorer` mit Modi `none|keyword|vector|llm`

### QualityEvaluator Rejects: Config-gesteuert, Scoring first

- **Phase 1 (Default):** `empathy_rejects_hard = false` — empathy_alignment gescored (1-5), Repair-Hints, kein Hard Reject
- **Phase 2 (nach Benchmark):** `empathy_rejects_hard = true` — Mirror Token in B + Longing-Anker in C werden Hard Rejects
- **Scope-Guard:** Empathy-Rejects nur wenn `script.empathy_map_id != null` + Kernel vorhanden
- **Repair-Hints:** Explizite Token-Listen ("B muss enthalten: [token1|token2]")

### Implementierungsstrategie: Vertical Slice

3 Slices, jeder liefert funktionalen End-to-End-Wert.

---

## 1. Datenmodell und Migrationen

### 1.1 scripts Tabelle

```
scripts.empathy_map_id  →  unsignedBigInteger, nullable, FK → empathy_maps.id
                            onDelete: SET NULL
```

Script Model:

```php
// fillable: + 'empathy_map_id'
public function empathyMap(): BelongsTo
{
    return $this->belongsTo(EmpathyMap::class);
}
```

EmpathyMap Model (inverse):

```php
public function scripts(): HasMany
{
    return $this->hasMany(Script::class);
}
```

### 1.2 script_stages Tabelle

```
script_stages.empathy_kernel_snapshot  →  JSON, nullable
script_stages.empathy_kernel_hash     →  string(64), nullable (sha256)
```

ScriptStage Model:

```php
// fillable: + 'empathy_kernel_snapshot', 'empathy_kernel_hash'
// casts: + 'empathy_kernel_snapshot' => 'array'
```

### 1.3 benchmark_scenarios Tabelle

```
benchmark_scenarios.empathy_kernel_fixture  →  JSON, nullable
```

BenchmarkScenario Model:

```php
// fillable: + 'empathy_kernel_fixture'
// casts: + 'empathy_kernel_fixture' => 'array'
```

### 1.4 Factories und Seeders

- `ScriptFactory`: State `->withEmpathyMap()` erstellt Script + verknuepfte EmpathyMap
- `ScriptStageFactory`: State `->withKernelSnapshot(array $kernel)`
- `BenchmarkScenarioFactory`: State `->withEmpathyFixture(array $kernel)`

---

## 2. EmpathyKernel Value Object und KernelBuilder

### 2.1 EmpathyKernel (Value Object)

**Pfad:** `app/Ai/Support/EmpathyKernel.php`

```php
final readonly class EmpathyKernel
{
    public function __construct(
        /** @var array<int, string> Top 3 aus pains + barriers */
        public array $fears,
        /** @var array<int, string> Top 3 aus gains */
        public array $longings,
        /** @var array<int, string> Top 3 aus barriers (Kaufblocker) */
        public array $doubts,
        /** @var array<int, string> 8-15 Originalsprache-Marker aus says_does + thinks_feels */
        public array $mirrorTokens,
        /** @var array{environment: array, experience: array, values: array} je 2 Anker */
        public array $sceneAnchors,
        /** @var array<int, string> Top 5 Entscheidungskriterien */
        public array $decisionCriteria,
        /** @var string 1-Satz Dramaturgie: Selbstschutz → Systemmisstrauen → Pruefmassstab */
        public string $throughline,
        /** @var array{empathy_map_id: int, updated_at: string, kernel_version: string} */
        public array $sourceMeta,
    ) {}

    public static function fromArray(array $data): self;
    public function forLayer(string $layer): array;       // scene_anchors fuer eine Ebene
    public function allWordingMarkers(): array;            // mirrorTokens + fears + longings merged
    public function hash(): string;                        // sha256(json_encode($this->toArray()))
    public function toArray(): array;                      // fuer Snapshot-Persistenz
}
```

Designentscheidungen:

- `readonly` — immutable nach Konstruktion
- `hash()` eingebaut — kein externer KernelHasher noetig
- `forLayer()` — Stage01 fragt pro Ebene die scene_anchors ab
- `allWordingMarkers()` — Evaluator prueft ob Mirror Tokens im Output auftauchen

### 2.2 EmpathyKernelBuilder (Service)

**Pfad:** `app/Services/EmpathyKernelBuilder.php`

```
EmpathyMap
    |
    v
Deterministischer Extraktor
    fears    ← pains + barriers (Top 3, nach Priority)
    longings ← gains (Top 3)
    doubts   ← barriers (Top 3, Kaufblocker)
    mirrorTokens ← says_does + thinks_feels (8-15 Tokens)
    decisionCriteria ← decision_criteria (Top 5)
    sceneAnchors ← Heuristik aus sees + says_does (so weit moeglich)
    throughline ← Template-basiert aus fears[0]/longings[0]/doubts[0]
    |
    v
Quality-Gate
    scene_anchors: 2/2 pro Ebene?
    Triplet komplett? (Ort + Handlung + Gegenstand)
    throughline: Dramaturgie-Satz, nicht generisch?
    Alles OK → return Kernel
    Gate failed + Config erlaubt LLM → weiter
    Gate failed + Config verbietet LLM → return Kernel (best-effort)
    |
    v (nur wenn noetig + erlaubt)
EmpathyFusionAgent (Temp 0.0, Timeout 60s)
    Enriched nur: sceneAnchors + throughline
    Rest bleibt deterministisch
```

Methoden:

```php
class EmpathyKernelBuilder
{
    public function build(EmpathyMap $map): EmpathyKernel;
    public function needsLlmEnrichment(EmpathyKernel $kernel): bool;
    private function extractFears(EmpathyMap $map): array;
    private function extractLongings(EmpathyMap $map): array;
    private function extractDoubts(EmpathyMap $map): array;
    private function extractMirrorTokens(EmpathyMap $map): array;
    private function extractSceneAnchors(EmpathyMap $map): array;
    private function buildThroughline(array $fears, array $longings, array $doubts): string;
}
```

### 2.3 EmpathyFusionAgent

**Pfad:** `app/Ai/Agents/EmpathyFusionAgent.php`

Wird nur vom KernelBuilder aufgerufen wenn Quality-Gate fehlschlaegt und Config es erlaubt.

- **Temp:** 0.0 (Determinismus)
- **Timeout:** 60s
- **Input:** EmpathyMap-Kontext (kompakt, via KernelBuilder formatiert)
- **Output:** `{ scene_anchors: { environment: [...], experience: [...], values: [...] }, throughline: string }`
- **Regeln:** Kamera-Regel kompatibel, keine MBA-Sprache, direkte Ableitbarkeit aus Map

---

## 3. Config und Feature Flags

**Pfad:** `config/venditorix.php` (neu)

```php
return [
    'empathy_kernel' => [
        'required' => (bool) env('VENDITORIX_EMPATHY_KERNEL_REQUIRED', true),
        'llm_enrichment' => (bool) env('VENDITORIX_EMPATHY_LLM_ENRICHMENT', true),
        'llm_mode' => env('VENDITORIX_EMPATHY_LLM_MODE', 'fallback'),
    ],
    'belief_resonance' => [
        'scorer' => env('VENDITORIX_BELIEF_SCORER', 'keyword'),
        'top_k' => (int) env('VENDITORIX_BELIEF_TOP_K', 3),
    ],
    'evaluator' => [
        'empathy_rejects_hard' => (bool) env('VENDITORIX_EMPATHY_REJECTS_HARD', false),
    ],
];
```

Defaults sind der sichere Pfad: `required=true`, `llm_enrichment=true`, `llm_mode=fallback`, `scorer=keyword`, `empathy_rejects_hard=false`.

Zugriff ueberall via `config('venditorix.empathy_kernel.required')` etc.

---

## 4. Pipeline und Orchestrator

### 4.1 Neuer Flow (ScriptOrchestratorAgent)

```
selectBeliefs
    |
    v
buildEmpathyKernel  ← NEU (wenn script.empathy_map_id gesetzt)
    |
    v
rankBeliefsByResonance  ← NEU (primary + supporting markieren)
    |
    v
enrichBeliefsWithReframeLogic  (wie bisher)
    |
    v
Stage01WarmUpAgent(script, rankedBeliefs, empathyKernel)  ← Kernel als Pflichtinput
    |
    v
QualityEvaluator(output, empathyKernel)  ← Kernel fuer empathy_alignment
    |
    v
Persist: ScriptStage.empathy_kernel_snapshot + hash
```

### 4.2 Constructor erweitert

```php
public function __construct(
    private AiProviderService $providerService,
    private EmpathyKernelBuilder $kernelBuilder,
    private BeliefResonanceScorer $resonanceScorer,
) {}
```

### 4.3 generate() Methode

```php
public function generate(Script $script, int $stageNumber, ...): array
{
    // 1. Beliefs auswaehlen (wie bisher)
    // 2. NEU: Kernel bauen wenn Map vorhanden
    // 3. NEU: Beliefs nach Kernel-Resonanz ranken
    // 4. Reframe-Logik anreichern (wie bisher)
    // 5. Stage Agent aufrufen — Kernel wird durchgereicht

    return [
        'reasoning' => ...,
        'blocks' => ...,
        'usage' => ...,
        'meta' => ...,
        'empathy_kernel' => $kernel?->toArray(),
        'empathy_kernel_hash' => $kernel?->hash(),
    ];
}
```

### 4.4 Fail-Fast Contract

```php
private function buildEmpathyKernel(Script $script): ?EmpathyKernel
{
    if (! $script->empathy_map_id) {
        return null;
    }

    $map = $script->empathyMap;

    if (! $map && config('venditorix.empathy_kernel.required')) {
        throw new EmpathyKernelRequiredException(
            "Script {$script->id} hat empathy_map_id aber Map existiert nicht."
        );
    }

    return $this->kernelBuilder->build($map);
}
```

### 4.5 resolveAgent() — Kernel durchreichen

```php
public function resolveAgent(Script $script, int $stageNumber, int $exampleCount = 3, ?EmpathyKernel $kernel = null): StageAgent
{
    return match ($stageNumber) {
        1 => new Stage01WarmUpAgent($script, $exampleCount, $kernel),
        default => throw new InvalidArgumentException("Stage {$stageNumber} not implemented."),
    };
}
```

### 4.6 Belief-Ranking

Return-Struktur pro Ebene:

```php
[
    'environment' => ['primary' => Belief, 'supporting' => [Belief, ...], 'scores' => [...]],
    'experience'  => ['primary' => Belief, 'supporting' => [Belief, ...], 'scores' => [...]],
    'values'      => ['primary' => Belief, 'supporting' => [Belief, ...], 'scores' => [...]],
]
```

### 4.7 Neue Exception

**Pfad:** `app/Exceptions/EmpathyKernelRequiredException.php`

RuntimeException-Subklasse. Wird vom Livewire-Frontend als User-Fehlermeldung angezeigt.

---

## 5. Stage01 Prompt-Erweiterungen

Nur zwei gezielte Ergaenzungen. Der bestehende 646-Zeilen-Agent bleibt intakt.

### 5.1 Constructor erweitert

```php
public function __construct(
    public Script $script,
    public int $exampleCount = 3,
    public ?EmpathyKernel $kernel = null,
) {}
```

### 5.2 Ergaenzung A: B-Zone / C-Zone Designprinzip

Neue Methode in StageAgent (Basisklasse):

```php
protected function empathyZoneDesignPrinzip(): string
```

Prompt-Text (~120 Woerter):

```
B = GEDANKENLESEN-ZONE (maximal kundenspezifisch)
- Die Szene im B-Teil muss den Kunden in SEINER Welt zeigen
- Nutze Mirror Tokens (Originalsprache des Kunden) woertlich
- Zeige das SYMPTOM des Fears/Pain als filmbare Szene
- Je praeziser die Szene, desto staerker der "Woher weiss der das?"-Effekt

C = PACING-ZONE (maximal allgemein)
- Der Volksglaubenssatz im C-Teil muss universell sein
- Taxifahrer-Test: Wuerde ein Unbeteiligter sofort nicken?
- Das Longing/Gain schwingt als HOEHERER WERT mit, nicht als Pitch
- Abstraktions-Lift: Problem-Ebene → Wert-Ebene

REGEL: Empathy befeuert B. Kybernetik stabilisiert C.
```

Einbau: Nach `cameraRuleInstruction()`. Nur wenn `$this->kernel !== null`.

### 5.3 Ergaenzung B: Empathy-Triade-Pflicht

Neue Methode in Stage01WarmUpAgent:

```php
private function empathyTriadeInstruction(): string
```

Fuer jede Wirklichkeit muss intern belegt werden:

1. FEAR/PAIN — welcher Kundenangst begegnet wird
2. LONGING/GAIN — muss in C als hoeherer Wert mitschwingen
3. DOUBT/BARRIER — B-Szene zeigt das Symptom
4. MIRROR TOKEN — mindestens 1 Originalsprache-Marker woertlich im B-Teil
5. DRAMATURGIE (Throughline) — Block 1: Selbstschutz, Block 2: Systemmisstrauen, Block 3: Pruefmassstab

Einbau: Nur wenn `$this->kernel !== null`. Nach Belief-Instruktionen.

### 5.4 scriptContext() Erweiterung (in StageAgent)

Kernel-Summary statt Map-Dump (~100-150 Tokens zusaetzlich):

```php
protected function empathyKernelContext(): string
```

Liefert kompakten Text mit Aengste, Sehnsuechte, Zweifel, Mirror Tokens, Entscheidungskriterien, Dramaturgie, Szene-Anker pro Ebene.

### 5.5 Schema-Erweiterung

Pro Wirklichkeit ein optionales Feld:

```php
'empathy_triade' => $schema->object([
    'fear_used' => $schema->string(),
    'longing_used' => $schema->string(),
    'doubt_used' => $schema->string(),
    'mirror_token_used' => $schema->string(),
])->nullable(),
```

### 5.6 Was sich NICHT aendert

- Alle bestehenden Methoden bleiben unveraendert
- Few-Shot-Beispiele bleiben (Schema-Fix kommt separat)
- exampleCount Logik bleibt
- Fallback wenn kernel === null: Stage01 arbeitet wie bisher (belief-only)

---

## 6. ReframeLogicAgent Stil-Tuning

### 6.1 Temperatur

```php
#[Temperature(0.3)]  // war: 0.65
```

### 6.2 Few-Shots auf Volksglaubenssatz-Ton

| Feld | Aktuell (MBA) | Neu (Fuchs) |
|------|---------------|-------------|
| Bsp 1 gegenteil | "Beidseitiger wirtschaftlicher Mehrwert" | "Beidseitiger wirtschaftlicher Nutzen" |
| Bsp 1 naturgesetz_prinzip | "Das Gesetz der wertstiftenden Zusammenarbeit" | "Das Gesetz der fairen Zusammenarbeit" |
| Bsp 1 suggestion | "...Prinzip des gemeinsamen Mehrwerts..." | "...Grundsatz, dass beide Seiten etwas davon haben..." |
| Bsp 2 gegenteil | "Operative Kontinuitaet und Sicherheit" | "Arbeitsfaehigkeit und Sicherheit im Alltag" |
| Bsp 2 naturgesetz_prinzip | "Das Prinzip der Handlungsfaehigkeit durch Struktur" | "Das Prinzip, dass gute Werkzeuge den Alltag leichter machen" |
| Bsp 2 suggestion | "...echte operative Souveraenitaet..." | "...echte Arbeitsfaehigkeit bedeutet, dass ein neues Werkzeug den Tagesablauf zu keinem Zeitpunkt lahmlegt." |
| Bsp 3 gegenteil | "Intuitive Klarheit und Beherrschbarkeit" | "Durchblick und Beherrschbarkeit" |
| Bsp 3 suggestion | "...Komplexitaet der Technik den Blick...verstellt..." | "...gute Technik sich anfuehlt wie ein Werkzeug, das man nach fuenf Minuten bedienen kann, ohne die Anleitung zu lesen." |

### 6.3 Tag-Question-Verbot in suggestion

Neue Instruktion im Prompt:

```
Die suggestion ist ein Kompass-Satz, KEIN fertiger Gespraechsbaustein.
Bestaetigungstags (oder?, nicht wahr?, stimmts?) gehoeren in den D-Teil und
sind in der suggestion VERBOTEN.
```

Few-Shots angepasst: Alle drei Suggestions enden ohne Tag-Question.

### 6.4 Was sich NICHT aendert

- Schema bleibt identisch
- Warum-Kette Logik bleibt
- Dornen-Vermeidung bleibt
- Ericksonsche Nominalisierungen bleiben erlaubt
- Beduerfnis-Filter bleibt

---

## 7. BeliefResonanceScorer

### 7.1 Interface (Strategy Pattern)

**Pfad:** `app/Contracts/BeliefResonanceScorer.php`

```php
interface BeliefResonanceScorer
{
    /**
     * @param  Collection<int, Belief>  $beliefs
     * @return array{primary: Belief, supporting: array<int, Belief>, scores: array<int, float>}
     */
    public function scoreAndRank(Collection $beliefs, EmpathyKernel $kernel): array;
}
```

Aufloesung via Config im AppServiceProvider:

```php
$this->app->bind(BeliefResonanceScorer::class, function () {
    return match (config('venditorix.belief_resonance.scorer')) {
        'keyword' => new KeywordResonanceScorer(),
        'vector'  => new VectorResonanceScorer(),   // Phase 2
        'llm'     => new LlmResonanceScorer(),      // Phase 3
        default   => new NullResonanceScorer(),
    };
});
```

### 7.2 NullResonanceScorer

**Pfad:** `app/Services/Scoring/NullResonanceScorer.php`

Bisheriges Verhalten: erster Belief = primary, Rest = supporting. Alle Scores 0.0.

### 7.3 KeywordResonanceScorer (Phase 1)

**Pfad:** `app/Services/Scoring/KeywordResonanceScorer.php`

Scoring-Algorithmus:

```
Normalisierung:
  lowercase, Umlaute normalisieren (ae→ae), Satzzeichen raus,
  deutsche Stopwords entfernen, kein Stemming

Score = gewichtete Summe:
  Exact phrase match (Mirror Token als Phrase im Belief)  → +0.4
  Token overlap (unique tokens Jaccard)                    → +0.4
  Kernel-Feld-Gewichte:
    mirrorTokens     → 3.0
    fears/longings   → 2.0
    doubts           → 1.5
    decisionCriteria → 1.0

  Final = clamp(weighted_sum / max_possible, 0.0, 1.0)
```

Top-K Begrenzung via `config('venditorix.belief_resonance.top_k')`.

### 7.4 Placeholder fuer Phase 2 + 3

- `VectorResonanceScorer` — wenn pgvector-Pipeline aktiviert wird
- `LlmResonanceScorer` — nur als Tiebreaker bei score_delta < 0.05

### 7.5 Integration im Orchestrator

selectBeliefs() filtert weiterhin nach Scope-Prioritaet (product > industry > general). Der Scorer re-rankt innerhalb der bereits verfuegbaren Beliefs — er laedt keine neuen.

---

## 8. QualityEvaluator Erweiterungen

### 8.1 Neues Kriterium: empathy_alignment

```php
'empathy_alignment' => [
    'label' => 'Empathy-Verankerung',
    'description_1' => 'Kein erkennbarer Bezug zur Kundenwelt. B-Teil nutzt keine Kundensprache. C-Teil hat keinen Longing/Gain-Anker.',
    'description_5' => 'Der Kunde erkennt SEINE Welt: B enthaelt woertliche Mirror Tokens. C laesst sein tiefstes Longing als hoeheren Wert mitschwingen.',
],
```

Nur wenn Kernel vorhanden. Sonst null (keine unfaire Bestrafung).

### 8.2 Constructor erweitert

```php
public function __construct(
    public int $stageNumber,
    public string $scenarioContext,
    public array $beliefs,
    public array $texts,
    public ?EmpathyKernel $kernel = null,
) {}
```

### 8.3 Empathy-Pruefblock im Prompt

Prueft fuer jede Wirklichkeit: Mirror Token in B? Longing in C? Fear-Symptom in B-Szene?

### 8.4 Config-gesteuerte Hard Rejects

Nur wenn `$this->kernel && config('venditorix.evaluator.empathy_rejects_hard')`:

- Regel 9 — Mirror-Token-Verweigerung: kein Mirror Token in B → overall gedeckelt auf 2.0
- Regel 10 — Longing-Vakuum: kein Longing-Anker in C → overall gedeckelt auf 2.0

### 8.5 Schema-Erweiterung

```php
'empathy_alignment' => $schema->integer()->min(1)->max(5)->nullable(),
'mirror_tokens_found' => $schema->array()->items($schema->string())->nullable(),
```

### 8.6 Overall-Berechnung (Weighted)

Wenn Kernel vorhanden (10 Kriterien, gewichtet):

```
Faktor 1.5: gedankenlesen_effekt, dramaturgie, empathy_alignment
Faktor 1.0: alle anderen 7 Kriterien
Overall = gewichtete Summe / Summe der Gewichte (gerundet auf 1 Dezimalstelle)
```

Ohne Kernel: bisherige Berechnung (9 Kriterien, gleichgewichtet).

### 8.7 Repair-Hints im Auto-Loop

Wenn empathy_alignment < 3:

- Explizite Mirror-Token-Liste zum Einbauen
- Explizite Longing-Liste fuer C-Teil
- Gezielte Hints statt vager "mach es besser"-Anweisungen

### 8.8 Was sich NICHT aendert

- Bestehende 9 Kriterien identisch
- Bestehende 8 Reject-Regeln identisch
- Resonanz-Zertifizierung bleibt (overall >= 4.5)
- Dornen-Pruefung / Reframe-Level / Triggered-Need bleiben
- Ohne EmpathyMap: 100% rueckwaertskompatibel

---

## 9. Benchmark-Firewall und CI-Guardrails

### 9.1 Gold-Fixtures

5-10 initiale Fixtures, organisch wachsend. Gespeichert als JSON in `database/fixtures/empathy-benchmarks/`.

Fixture-Struktur:

```json
{
    "name": "Versicherung-Skeptiker-GF",
    "empathy_kernel": {},
    "beliefs": { "environment": {}, "experience": {}, "values": {} },
    "script_config": { "speech_type": "nk_termin", "..." },
    "expected_patterns": {
        "mirror_tokens_required": ["Provision", "aufgeschwatzt"],
        "longing_anchors_required": ["faire Beratung"],
        "min_empathy_alignment": 3,
        "min_overall": 3.5
    }
}
```

### 9.2 BenchmarkScenario nutzt Fixtures

Wenn `empathy_kernel_fixture` gesetzt, wird fixierter Kernel statt Live-Map verwendet.

### 9.3 Schema-Validation Test (CI-Gate)

**Pfad:** `tests/Unit/FewShotSchemaValidationTest.php`

- Alle Few-Shot-Antworten validieren gegen Schema
- a/b/c/d statt a_teil/b_teil
- Keine Tag-Questions in ReframeLogic suggestions

### 9.4 Kernel-Determinismus Test

**Pfad:** `tests/Unit/EmpathyKernelBuilderTest.php`

- Gleiche Map → gleicher Hash
- Korrekte Extraktion aller Felder
- Quality-Gate erkennt fehlende/generische Daten
- Config-Respekt (llm_enrichment=false → kein Agent-Call)

### 9.5 Pipeline-Contract Test

**Pfad:** `tests/Feature/EmpathyPipelineContractTest.php`

- empathy_map_id → Kernel wird gebaut
- Kein empathy_map_id → null, belief-only
- Map geloescht + required=true → Exception
- Snapshot + Hash werden persistiert

### 9.6 Benchmark-Regression Test

**Pfad:** `tests/Feature/BenchmarkRegressionTest.php`

Separater CI-Job (manuell/nightly, macht API-Calls). Prueft Median, Reject-Rate, empathy_alignment gegen Gold-Fixtures.

---

## 10. Slice-Zuordnung

### Slice 1: Empathy-Kernel → Stage01 → Output (End-to-End-Pfad)

| # | Aufgabe | Dateien |
|---|---------|---------|
| 1.1 | Migration: scripts.empathy_map_id FK | migration |
| 1.2 | Migration: script_stages Kernel-Felder | migration |
| 1.3 | Migration: benchmark_scenarios Fixture-Feld | migration |
| 1.4 | Script Model: Relation + fillable | `app/Models/Script.php` |
| 1.5 | ScriptStage Model: casts + fillable | `app/Models/ScriptStage.php` |
| 1.6 | BenchmarkScenario Model: casts + fillable | `app/Models/BenchmarkScenario.php` |
| 1.7 | EmpathyMap Model: inverse scripts() | `app/Models/EmpathyMap.php` |
| 1.8 | Config venditorix.php | `config/venditorix.php` (neu) |
| 1.9 | EmpathyKernel Value Object | `app/Ai/Support/EmpathyKernel.php` (neu) |
| 1.10 | EmpathyKernelBuilder Service | `app/Services/EmpathyKernelBuilder.php` (neu) |
| 1.11 | EmpathyFusionAgent | `app/Ai/Agents/EmpathyFusionAgent.php` (neu) |
| 1.12 | EmpathyKernelRequiredException | `app/Exceptions/EmpathyKernelRequiredException.php` (neu) |
| 1.13 | ScriptOrchestratorAgent: Pipeline-Wiring | `app/Ai/Agents/ScriptOrchestratorAgent.php` |
| 1.14 | Stage01WarmUpAgent: Kernel + Prompt | `app/Ai/Agents/Stage01WarmUpAgent.php` |
| 1.15 | StageAgent: Designprinzip + KernelContext | `app/Ai/Agents/StageAgent.php` |
| 1.16 | ReframeLogicAgent: Temp + Few-Shots + Tag-Verbot | `app/Ai/Agents/ReframeLogicAgent.php` |
| 1.17 | Few-Shot Schema-Fix | `app/Ai/Agents/Stage01WarmUpAgent.php` |
| 1.18 | Factory States | Factories |
| 1.19 | Test: EmpathyKernel Determinismus | `tests/Unit/EmpathyKernelBuilderTest.php` (neu) |
| 1.20 | Test: Few-Shot Schema Validation | `tests/Unit/FewShotSchemaValidationTest.php` (neu) |
| 1.21 | Test: Pipeline Contract | `tests/Feature/EmpathyPipelineContractTest.php` (neu) |

**Ergebnis:** Script mit EmpathyMap generiert Stage01-Output mit Kernel-Kontext. Determinismus nachweisbar. Ohne Map alles wie bisher.

### Slice 2: Quality + Resonanz (Evaluator + Belief-Auswahl)

| # | Aufgabe | Dateien |
|---|---------|---------|
| 2.1 | BeliefResonanceScorer Interface | `app/Contracts/BeliefResonanceScorer.php` (neu) |
| 2.2 | NullResonanceScorer | `app/Services/Scoring/NullResonanceScorer.php` (neu) |
| 2.3 | KeywordResonanceScorer | `app/Services/Scoring/KeywordResonanceScorer.php` (neu) |
| 2.4 | Service Provider Binding | `app/Providers/AppServiceProvider.php` |
| 2.5 | Orchestrator: rankBeliefs() | `app/Ai/Agents/ScriptOrchestratorAgent.php` |
| 2.6 | QualityEvaluator: empathy_alignment | `app/Ai/Agents/QualityEvaluatorAgent.php` |
| 2.7 | QualityEvaluator: Schema + weighted Overall | `app/Ai/Agents/QualityEvaluatorAgent.php` |
| 2.8 | QualityEvaluator: Config-gesteuerte Rejects | `app/Ai/Agents/QualityEvaluatorAgent.php` |
| 2.9 | Orchestrator: Repair-Hints | `app/Ai/Agents/ScriptOrchestratorAgent.php` |
| 2.10 | Test: KeywordResonanceScorer | `tests/Unit/KeywordResonanceScorerTest.php` (neu) |
| 2.11 | Test: QualityEvaluator empathy | `tests/Feature/QualityEvaluatorEmpathyTest.php` (neu) |

**Ergebnis:** Beliefs nach Kernel-Resonanz priorisiert. Output auf Empathy-Verankerung gescored. Repair-Loop mit gezielten Hints.

### Slice 3: Benchmark-Firewall + Haerten (CI-Schutz)

| # | Aufgabe | Dateien |
|---|---------|---------|
| 3.1 | Gold-Fixtures (5 initiale) | `database/fixtures/empathy-benchmarks/*.json` (neu) |
| 3.2 | BenchmarkScenario Fixture-Nutzung | Benchmark-Run Logik |
| 3.3 | Factory State: withEmpathyFixture() | `database/factories/BenchmarkScenarioFactory.php` |
| 3.4 | Test: Benchmark-Regression | `tests/Feature/BenchmarkRegressionTest.php` (neu) |

**Ergebnis:** Empathy-Benchmarks deterministisch gegen Gold-Fixtures. Quality-Regression wird erkannt.

---

## Neue Dateien (gesamt)

```
app/
  Ai/Agents/EmpathyFusionAgent.php
  Ai/Support/EmpathyKernel.php
  Contracts/BeliefResonanceScorer.php
  Exceptions/EmpathyKernelRequiredException.php
  Services/EmpathyKernelBuilder.php
  Services/Scoring/NullResonanceScorer.php
  Services/Scoring/KeywordResonanceScorer.php

config/venditorix.php

database/
  fixtures/empathy-benchmarks/*.json (5 Stueck)
  migrations/ (3 neue)

tests/
  Unit/EmpathyKernelBuilderTest.php
  Unit/FewShotSchemaValidationTest.php
  Unit/KeywordResonanceScorerTest.php
  Feature/EmpathyPipelineContractTest.php
  Feature/QualityEvaluatorEmpathyTest.php
  Feature/BenchmarkRegressionTest.php
```

## Geaenderte Dateien (gesamt)

```
app/Ai/Agents/ScriptOrchestratorAgent.php
app/Ai/Agents/Stage01WarmUpAgent.php
app/Ai/Agents/StageAgent.php
app/Ai/Agents/ReframeLogicAgent.php
app/Ai/Agents/QualityEvaluatorAgent.php
app/Models/Script.php
app/Models/ScriptStage.php
app/Models/BenchmarkScenario.php
app/Models/EmpathyMap.php
app/Providers/AppServiceProvider.php
database/factories/ScriptFactory.php
database/factories/ScriptStageFactory.php
database/factories/BenchmarkScenarioFactory.php
```
