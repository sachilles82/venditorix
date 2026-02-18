# Stage-Agent Prototyp Design — Stage01WarmUpAgent

**Datum:** 18. Februar 2026
**Status:** Genehmigt
**Scope:** Prototyp Stufe 1, dann Pattern auf 11 weitere Stufen ausrollen

---

## 1. Zusammenfassung

Ersetze den generischen Prompt in `DeepSeekProvider::generateStage()` durch einen spezialisierten Laravel AI SDK Agent für Stufe 1 (Aufwärmphase). Der Agent kennt die A+B+C+D Syntax-Formel, die vollständige Bausteinbibliothek (41 Startsequenzen, 5 Wahrnehmungstypen, 4 Bestätigungstags) und 34 Few-Shot-Beispiele.

Dies ist der Prototyp. Nach Validierung wird das Pattern auf die restlichen 11 Stufen ausgerollt.

---

## 2. Architektur

```
GenerateScriptStage Job (angepasst)
  → ScriptOrchestratorAgent (neu, PHP-Klasse)
    → Stage01WarmUpAgent (neu, Laravel AI SDK Agent)
      → DeepSeek API via Laravel AI SDK Provider
        → Structured Output: { blocks: [{block_type, label, content, sort_order}] }
    → Blocks gespeichert via $stage->blocks()->create()
```

### 2.1 Neue Dateien

```
app/Ai/Agents/
├── StageAgent.php              # Abstrakte Base-Klasse
├── Stage01WarmUpAgent.php      # Prototyp-Agent mit Stufe-1-Wissen
└── ScriptOrchestratorAgent.php # Koordiniert Stage-Agents

database/migrations/
└── xxxx_add_embedding_to_stage_blocks.php  # pgvector

tests/Feature/Ai/
├── Stage01WarmUpAgentTest.php
├── ScriptOrchestratorAgentTest.php
└── GenerateScriptStageTest.php  # (überschreibt bestehenden Test)
```

### 2.2 Gelöschte Dateien

```
app/Contracts/AiProvider.php
app/Services/Ai/DeepSeekProvider.php
app/Services/Ai/FakeProvider.php
app/Services/Ai/AiProviderManager.php
tests/Unit/Services/Ai/AiProviderManagerTest.php
tests/Feature/DeepSeekProviderTest.php
```

### 2.3 Geänderte Dateien

```
app/Jobs/GenerateScriptStage.php  # AiProviderManager → ScriptOrchestratorAgent
tests/Feature/Jobs/GenerateScriptStageTest.php  # FakeProvider → Agent::fake()
tests/Feature/Scripts/FullFlowTest.php  # AiProviderManager → Agent::fake()
```

---

## 3. StageAgent Base-Klasse

Abstrakte Klasse die gemeinsame Logik für alle 12 Agents teilt:

```php
abstract class StageAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(public Script $script) {}

    abstract public function stageNumber(): int;
    abstract public function instructions(): Stringable|string;
    abstract public function messages(): iterable;
    abstract public function schema(JsonSchema $schema): array;

    // Formatiert Script-Kontext für den Prompt
    protected function scriptContext(): string
    {
        $concerns = is_array($this->script->customer_concerns)
            ? implode(', ', $this->script->customer_concerns)
            : ($this->script->customer_concerns ?? 'keine');

        return <<<CONTEXT
        - Branche: {$this->script->industry}
        - Produkt/Dienstleistung: {$this->script->product}
        - Zielgruppe: {$this->script->target_audience}
        - Kundenbedenken: {$concerns}
        - Gesprächstyp: {$this->script->speech_type}
        CONTEXT;
    }
}
```

---

## 4. Stage01WarmUpAgent

### 4.1 Instructions (~1.5k Tokens)

Enthält:
- Rollenbeschreibung: Experte für kybernetische Verkaufstechnik, Stufe 1
- Definition: Unbestreitbare Wirklichkeiten — Gemeinsamkeiten aufdecken
- Syntax-Formel A+B+C+D mit Erklärung jedes Teils
- Komplette Typ-A Startsequenzen (41 Stück) als Referenz
- Die 5 Wahrnehmungstypen (Typ B): gesehen, erlebt, gehört, gefühlt, Gedanken machen
- Die 4 Bestätigungstags (Typ D): oder?, nicht wahr?, stimmt's?, sehe ich das richtig?
- Hinweis: Typ C (Volksglaubenssatz) kommt aus dem Script-Kontext (Branche/Kundenbedenken)
- Output-Regel: Generiere 2-4 unbestreitbare Wirklichkeiten

### 4.2 Messages (Few-Shot-Beispiele)

5-8 der 34 ausformulierten Beispiele als User/Assistant-Paare:

```php
public function messages(): iterable
{
    return [
        new Message('user', 'Generiere unbestreitbare Wirklichkeiten für einen Versicherungsverkäufer...'),
        new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie auch schon die Erfahrung gemacht', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass sich Versicherungsvertreter mehr für den Abschluss als für Ihre tatsächlichen Bedürfnisse interessieren', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestätigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]])),
        // ... weitere Beispiele
    ];
}
```

### 4.3 Schema (Structured Output)

```php
public function schema(JsonSchema $schema): array
{
    return [
        'blocks' => $schema->array()->items([
            'block_type' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
            'label' => $schema->string()->required(),
            'content' => $schema->string()->required(),
            'sort_order' => $schema->integer()->min(0)->required(),
        ])->required(),
    ];
}
```

### 4.4 Provider-Konfiguration

```php
#[Provider(Lab::DeepSeek)]
#[Temperature(0.7)]
#[Timeout(120)]
```

---

## 5. ScriptOrchestratorAgent

Keine AI-Agent-Klasse, sondern eine PHP-Service-Klasse:

```php
class ScriptOrchestratorAgent
{
    public function resolveAgent(Script $script, int $stageNumber): StageAgent
    {
        return match ($stageNumber) {
            1 => new Stage01WarmUpAgent($script),
            default => throw new InvalidArgumentException(
                "Stage {$stageNumber} agent not implemented yet."
            ),
        };
    }

    public function generate(Script $script, int $stageNumber): array
    {
        $agent = $this->resolveAgent($script, $stageNumber);
        $prompt = $this->buildPrompt($script, $stageNumber);
        $response = $agent->prompt($prompt);

        return $response['blocks'];
    }

    protected function buildPrompt(Script $script, int $stageNumber): string
    {
        // Script-Kontext + stufenspezifische Anweisung
    }
}
```

---

## 6. GenerateScriptStage Job (Änderung)

```php
// VORHER:
public function handle(AiProviderManager $manager): void
{
    $provider = $manager->resolve($script->ai_provider);
    $blocks = $provider->generateStage($script, $this->stage->stage_number);
    ...
}

// NACHHER:
public function handle(ScriptOrchestratorAgent $orchestrator): void
{
    $blocks = $orchestrator->generate($script, $this->stage->stage_number);
    ...
}
```

Rest des Jobs (Block-Speicherung, Status-Updates, Error-Handling) bleibt identisch.

---

## 7. pgvector Migration

```php
// Enable pgvector extension
DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

Schema::table('stage_blocks', function (Blueprint $table) {
    $table->vector('embedding', 1536)->nullable();
});
```

Die Embedding-Generierung kommt in einer späteren Phase. Die Spalte wird jetzt angelegt.

---

## 8. Test-Migration

### 8.1 Gelöschte Tests

- `tests/Unit/Services/Ai/AiProviderManagerTest.php` — Provider-Manager existiert nicht mehr
- `tests/Feature/DeepSeekProviderTest.php` — DeepSeekProvider existiert nicht mehr

### 8.2 Neue Tests

**Stage01WarmUpAgentTest.php:**
- Agent gibt korrektes Structured Output zurück (via Agent::fake())
- Agent enthält Script-Kontext in Prompt
- Agent-Instructions enthalten Syntax-Formel A+B+C+D
- Agent-Instructions enthalten Startsequenzen (Typ A)

**ScriptOrchestratorAgentTest.php:**
- Orchestrator resolved Stage01WarmUpAgent für stageNumber 1
- Orchestrator wirft Exception für nicht-implementierte Stufen
- generate() gibt Block-Array zurück

### 8.3 Angepasste Tests

**GenerateScriptStageTest.php:**
```php
// VORHER:
config(['ai.default' => 'fake']);
$script = Script::factory()->create(['ai_provider' => 'fake']);

// NACHHER:
Stage01WarmUpAgent::fake([
    json_encode(['blocks' => [
        ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
        ...
    ]]),
]);
```

**FullFlowTest.php:**
```php
// VORHER:
$job->handle(app(AiProviderManager::class));

// NACHHER:
Stage01WarmUpAgent::fake([...]);
$job->handle(app(ScriptOrchestratorAgent::class));
```

---

## 9. Datenfluss Zusammenfassung

```
User klickt "Generieren"
  → Livewire dispatcht GenerateScriptStage Job
    → Job injected ScriptOrchestratorAgent
      → Orchestrator resolved Stage01WarmUpAgent($script)
        → Agent.prompt() mit branchenspezifischem Kontext
          → DeepSeek API via Laravel AI SDK
            → Structured Output validiert A+B+C+D Schema
        → Orchestrator gibt blocks[] zurück
      → Job speichert Blocks via $stage->blocks()->create()
      → Job concateniert Blocks zu generated_text
      → Job updated StageStatus::Generated
      → Job prüft ob alle Stages fertig → ScriptStatus::Complete
```

---

## 10. Entscheidungen

| Entscheidung | Wahl | Begründung |
|---|---|---|
| Migration | Komplett ersetzen | Sauberer Schnitt, kein Legacy-Code |
| Scope | Nur NK-POS | Einziger Speech-Typ mit Dokumentation |
| Orchestrator | Ja, als PHP-Klasse | Architektur-Entscheidung, erweiterbar |
| pgvector | Jetzt einbauen | Spalte anlegen, Embeddings später |
| Provider | DeepSeek (Standard) | Bewährt, günstig, konfigurierbar per Agent |
| Prototyp | Stufe 1 zuerst | Detailliertestes Dokument, Pattern validieren |

---

## 11. Nicht im Scope

- Stufen 2-12 Agents (kommen nach Prototyp-Validierung)
- Embedding-Generierung (Spalte wird angelegt, Logik kommt später)
- Streaming-Support in Livewire
- Conversational Coach-Modus
- Multi-Provider Failover
- RemembersConversations (kein iteratives Verfeinern im Prototyp)
- BranchExpertAgent (Tool für Branchenrecherche)
