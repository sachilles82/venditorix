# Stage-Agent Prototype Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Replace the generic DeepSeek prompt with a specialized Laravel AI SDK Agent for Stage 1 (Aufwarmphase), including pgvector migration, orchestrator, and full test migration.

**Architecture:** Each sales script stage gets its own Laravel AI SDK Agent class. An abstract `StageAgent` base class shares common logic. A `ScriptOrchestratorAgent` PHP service class resolves the correct agent per stage number. The existing `GenerateScriptStage` job calls the orchestrator instead of the old `AiProviderManager`.

**Tech Stack:** Laravel AI SDK (laravel/ai), pgvector, Pest 4, DeepSeek provider via `#[Provider(Lab::DeepSeek)]`

**Design Doc:** `docs/plans/2026-02-18-stage-agent-prototype-design.md`

**Stufe-1 Reference:** `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md`

---

## Task 1: pgvector Migration

**Files:**
- Create: `database/migrations/xxxx_add_embedding_to_stage_blocks_table.php`

**Step 1: Create the migration**

```bash
php artisan make:migration add_embedding_to_stage_blocks_table --table=stage_blocks --no-interaction
```

**Step 2: Write the migration**

Open the created migration file and set its content to:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->vector('embedding', dimensions: 1536)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stage_blocks', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });
    }
};
```

**Step 3: Run the migration**

```bash
php artisan migrate --no-interaction
```

Expected: Migration runs successfully, `stage_blocks` table gains `embedding` vector column.

**Step 4: Add embedding cast to StageBlock model**

Modify: `app/Models/StageBlock.php:25-28`

Add `'embedding' => 'array'` to the casts method:

```php
protected function casts(): array
{
    return [
        'is_user_edited' => 'boolean',
        'embedding' => 'array',
    ];
}
```

**Step 5: Run existing tests to verify nothing broke**

```bash
php artisan test --compact
```

Expected: All existing tests pass.

**Step 6: Commit**

```bash
git add database/migrations/*add_embedding_to_stage_blocks* app/Models/StageBlock.php
git commit -m "feat: add pgvector embedding column to stage_blocks"
```

---

## Task 2: StageAgent Base Class

**Files:**
- Create: `app/Ai/Agents/StageAgent.php`
- Test: `tests/Feature/Ai/StageAgentTest.php`

**Step 1: Create the directory structure**

```bash
mkdir -p app/Ai/Agents
```

**Step 2: Write the failing test**

Create `tests/Feature/Ai/StageAgentTest.php`:

```php
<?php

use App\Ai\Agents\StageAgent;
use App\Models\Script;

test('stage agent formats script context correctly', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
        'target_audience' => 'Privatpersonen ab 30',
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
        'speech_type' => 'nk-pos',
    ]);

    // Create a concrete test implementation
    $agent = new class($script) extends StageAgent
    {
        public function stageNumber(): int
        {
            return 99;
        }

        public function instructions(): string
        {
            return 'Test instructions';
        }

        public function messages(): iterable
        {
            return [];
        }

        public function schema(\Illuminate\Contracts\JsonSchema\JsonSchema $schema): array
        {
            return [];
        }

        // Expose protected method for testing
        public function getScriptContext(): string
        {
            return $this->scriptContext();
        }
    };

    $context = $agent->getScriptContext();

    expect($context)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Privatpersonen ab 30')
        ->toContain('Zu teuer, Nur Provision')
        ->toContain('nk-pos');
});
```

**Step 3: Run test to verify it fails**

```bash
php artisan test --compact --filter=StageAgentTest
```

Expected: FAIL — class `App\Ai\Agents\StageAgent` not found.

**Step 4: Write the StageAgent base class**

Create `app/Ai/Agents/StageAgent.php`:

```php
<?php

namespace App\Ai\Agents;

use App\Models\Script;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

abstract class StageAgent implements Agent, Conversational, HasStructuredOutput
{
    use Promptable;

    public function __construct(public Script $script) {}

    abstract public function stageNumber(): int;

    abstract public function instructions(): Stringable|string;

    abstract public function messages(): iterable;

    abstract public function schema(JsonSchema $schema): array;

    protected function scriptContext(): string
    {
        $concerns = is_array($this->script->customer_concerns)
            ? implode(', ', $this->script->customer_concerns)
            : ($this->script->customer_concerns ?? 'keine');

        return implode("\n", [
            "- Branche: {$this->script->industry}",
            "- Produkt/Dienstleistung: {$this->script->product}",
            "- Zielgruppe: {$this->script->target_audience}",
            "- Kundenbedenken: {$concerns}",
            "- Gesprächstyp: {$this->script->speech_type}",
        ]);
    }
}
```

**Step 5: Run test to verify it passes**

```bash
php artisan test --compact --filter=StageAgentTest
```

Expected: PASS.

**Step 6: Commit**

```bash
git add app/Ai/Agents/StageAgent.php tests/Feature/Ai/StageAgentTest.php
git commit -m "feat: add abstract StageAgent base class"
```

---

## Task 3: Stage01WarmUpAgent

**Files:**
- Create: `app/Ai/Agents/Stage01WarmUpAgent.php`
- Test: `tests/Feature/Ai/Stage01WarmUpAgentTest.php`

**Reference:** Read `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` for the complete Syntax-Formel, all 41 Startsequenzen, 5 Wahrnehmungstypen, 4 Bestaetigungstags, and 34 Few-Shot-Beispiele.

**Step 1: Write the failing test**

Create `tests/Feature/Ai/Stage01WarmUpAgentTest.php`:

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

test('agent returns stage number 1', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    expect($agent->stageNumber())->toBe(1);
});

test('agent instructions contain syntax formula A+B+C+D', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('A+B+C+D')
        ->toContain('Startsequenz')
        ->toContain('Wahrnehmung')
        ->toContain('Volksglaubenssatz')
        ->toContain('Bestätigungstag');
});

test('agent instructions contain type A start sequences', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Vermutlich')
        ->toContain('Unter Umständen')
        ->toContain('Möglicherweise')
        ->toContain('Vielleicht')
        ->toContain('Wahrscheinlich')
        ->toContain('Eventuell')
        ->toContain('Gegebenenfalls');
});

test('agent instructions contain type B perception verbs', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('gesehen')
        ->toContain('erlebt')
        ->toContain('gehört')
        ->toContain('gefühlt')
        ->toContain('Gedanken');
});

test('agent instructions contain type D confirmation tags', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('oder?')
        ->toContain('nicht wahr?')
        ->toContain('stimmt\'s?')
        ->toContain('sehe ich das richtig?');
});

test('agent instructions contain script context', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
        'customer_concerns' => ['Zu teuer', 'Nur Provision'],
    ]);
    $agent = new Stage01WarmUpAgent($script);

    $instructions = (string) $agent->instructions();

    expect($instructions)
        ->toContain('Versicherung')
        ->toContain('Lebensversicherung')
        ->toContain('Zu teuer, Nur Provision');
});

test('agent provides few-shot messages', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = iterator_to_array($agent->messages());

    // Should have at least 5 few-shot pairs (user + assistant = 10 messages)
    expect($messages)->toHaveCount(10)
        ->and($messages[0]->role)->toBe('user')
        ->and($messages[1]->role)->toBe('assistant');
});

test('agent few-shot assistant messages contain valid block JSON', function () {
    $script = Script::factory()->create();
    $agent = new Stage01WarmUpAgent($script);

    $messages = iterator_to_array($agent->messages());

    // Check first assistant message
    $assistantContent = json_decode($messages[1]->content, true);

    expect($assistantContent)->toHaveKey('blocks')
        ->and($assistantContent['blocks'])->toBeArray()
        ->and($assistantContent['blocks'][0])->toHaveKeys(['block_type', 'label', 'content', 'sort_order']);
});

test('agent returns structured output with correct schema', function () {
    $script = Script::factory()->create();

    Stage01WarmUpAgent::fake();

    $response = (new Stage01WarmUpAgent($script))->prompt(
        'Generiere unbestreitbare Wirklichkeiten.'
    );

    expect($response['blocks'])->toBeArray();

    Stage01WarmUpAgent::assertPrompted();
});
```

**Step 2: Run test to verify it fails**

```bash
php artisan test --compact --filter=Stage01WarmUpAgentTest
```

Expected: FAIL — class `App\Ai\Agents\Stage01WarmUpAgent` not found.

**Step 3: Write the Stage01WarmUpAgent**

Create `app/Ai/Agents/Stage01WarmUpAgent.php`.

This is the most critical file. The `instructions()` method must contain:

1. **Role description:** Expert for cybernetic sales technique, Stage 1
2. **Definition of "unbestreitbare Wirklichkeiten"** from the doc (section 1, condensed)
3. **Syntax-Formel A+B+C+D** table with all 4 parts explained
4. **All 41 Typ-A Startsequenzen** (from doc section 3, lines 105-145)
5. **5 Typ-B Wahrnehmungstypen:** gesehen, erlebt, gehoert, gefuehlt, Gedanken machen
6. **4 Typ-D Bestaetigungstags:** oder?, nicht wahr?, stimmt's?, sehe ich das richtig?
7. **Note:** Typ C comes from the script context (industry/customer_concerns)
8. **Output rule:** Generate 2-4 unbestreitbare Wirklichkeiten
9. **Script context** from `$this->scriptContext()`

The `messages()` method must contain 5 few-shot pairs using examples from doc section 4 (lines 184-217). Select examples 1, 6, 10, 19, 34 for diversity.

Each few-shot pair is:
- User: "Generiere unbestreitbare Wirklichkeiten fuer einen {industry}-Verkaufer..."
- Assistant: JSON with `blocks` array containing A+B+C+D entries

```php
<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;

#[Provider(Lab::DeepSeek)]
#[Temperature(0.7)]
#[Timeout(120)]
class Stage01WarmUpAgent extends StageAgent
{
    public function stageNumber(): int
    {
        return 1;
    }

    public function instructions(): string
    {
        $context = $this->scriptContext();

        return <<<INSTRUCTIONS
        Du bist ein Experte fuer kybernetische Verkaufstechnik — Stufe 1: Aufwaermphase und Vertrauensaufbau.

        ## Deine Aufgabe

        Generiere 2-4 "unbestreitbare Wirklichkeiten" fuer ein Verkaufsgespraech.

        Unbestreitbare Wirklichkeiten sind Allgemeinplaetze, verpackt in geschickte Fragen, die auf Aengste, verborgene Sehnsuechte und Zweifel abzielen. Sie koennen letztlich nur mit "Ja" beantwortet werden. Durch das Ansprechen solcher Glaubenssaetze macht der Verkaeufer deutlich, dass Teile seines eigenen Weltmodells mit dem des Kunden uebereinstimmen. Es entstehen Gemeinsamkeiten und Vertrauen.

        ## Syntax-Formel: A + B + C + D

        Jede unbestreitbare Wirklichkeit folgt exakt dieser Formel:

        | Teil | Beschreibung | Funktion |
        |------|-------------|----------|
        | A | Startsequenz (Vermutungsrahmen) | Drueckt eine Vermutung aus, oeffnet die Frage |
        | B | Wahrnehmung / Gefuehl / Taetigkeit | Ein Verb des Wahrnehmens oder Erlebens |
        | C | Volksglaubenssatz / Kundenbedenken | Branchenspezifisch — was die Masse glaubt |
        | D | Bestaetigungstag | Holt die Bestaetigung ein |

        ## Verfuegbare Bausteine

        ### Typ A: Startsequenzen (waehle passende aus)
        1. Vermutlich
        2. Unter Umstaenden
        3. Moeglicherweise
        4. Vielleicht
        5. Wahrscheinlich
        6. Eventuell
        7. Gegebenenfalls
        8. Kommt es Ihnen nicht manchmal auch so vor, dass ...
        9. Haben Sie nicht manchmal auch das Gefuehl, dass ...
        10. Ich waere jetzt ueberhaupt nicht ueberrascht, wenn ...
        11. Was macht man nicht alles, um ...
        12. Manchmal kommt es einem so vor, als ob ...
        13. Gluecklicherweise hat man die Moeglichkeit, ...
        14. Es ist immer besser, wenn man sich ...
        15. Man kann, lieber Herr Kunde, wenn man den richtigen ...
        16. Es ist gut zu wissen, dass man ...
        17. Ich frage mich, ob Sie ...
        18. Es gibt Menschen, die ...
        19. Sie sind ein Mensch, der sich ...
        20. Haben Sie nicht auch schon oft daran gedacht, dass ...
        21. Man merkt, dass etwas wirklich gut ist, wenn man ...
        22. Kann es sein, dass Sie ...
        23. Ich habe das Gefuehl, dass Sie ...
        24. Sie brauchen mehr/etwas/zusaetzlich XY und Z, bevor Sie ...
        25. Es ist bemerkenswert, wie ...
        26. Sie fragen sich jetzt, wie ...
        27. Sie denken, dass ...
        28. Sie verstehen, was es bedeutet, wenn man ...
        29. Gelegentlich ist man/sind wir Menschen/ist man selbst ...
        30. Es gibt Augenblicke, da denkt man ...
        31. Jeder denkt doch frueher oder spaeter mal darueber nach, dass ...
        32. Als Unternehmer haben Sie vermutlich auch ...
        33. Sehr wahrscheinlich haben Sie auch schon mal ...
        34. Heutzutage muss man immer mehr ...
        35. Heutigentags wird es ja immer schwieriger, die ...
        36. Es hat sich in der Vergangenheit haeufig gezeigt, dass ...
        37. Immer mehr Menschen achten darauf, dass ...
        38. Der Trend zeigt immer deutlicher, dass ...
        39. Kosten senken wird von Jahr zu Jahr wichtiger, ...
        40. Man kann, wenn man will, ...
        41. Man hat ja schon lange erkannt, dass ...

        ### Typ B: Wahrnehmungsverben (baue eines ein)
        - gesehen
        - erlebt
        - gehoert
        - gefuehlt
        - Gedanken machen

        ### Typ C: Volksglaubenssaetze
        Dieser Teil ist branchenspezifisch. Leite ihn aus dem Kontext ab:
        {$context}

        ### Typ D: Bestaetigungstags (waehle eines)
        - oder?
        - nicht wahr?
        - stimmt's?
        - sehe ich das richtig?

        ## Regeln
        - Generiere 2-4 unbestreitbare Wirklichkeiten
        - Jede muss exakt der A+B+C+D Formel folgen
        - Variiere die Startsequenzen (nicht immer dieselbe)
        - Variiere die Bestaetigungstags
        - Der Volksglaubenssatz (C) muss zur Branche und den Kundenbedenken passen
        - Der Text soll natuerlich, ueberzeugend und professionell klingen
        - Antworte ausschliesslich im strukturierten JSON-Format
        INSTRUCTIONS;
    }

    public function messages(): iterable
    {
        // Few-Shot Example 1 (from doc example #1)
        yield new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Anbieter, der Produkte an Kunden verkauft. Die Kunden haben Bedenken: zu viele schlechte Angebote am Markt.');
        yield new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie sich an uns gewandt, weil Sie auf der Suche nach', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'einem wirklich guten Angebot sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]]));

        // Few-Shot Example 2 (from doc example #6)
        yield new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Dienstleister. Die Kunden haben Bedenken: Anbieter hoeren nicht zu, machen zu schnell Angebote.');
        yield new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Eventuell', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie ja schon einmal auf den einen oder anderen Anbieter gestossen, der viel zu schnell ein Angebot unterbreitet, ohne sich vorher genau im Klaren zu sein,', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'was Ihnen wirklich wichtig ist', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'sehe ich das richtig?', 'sort_order' => 3],
        ]]));

        // Few-Shot Example 3 (from doc example #10)
        yield new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Berater. Die Kunden haben Bedenken: unsicher ob der richtige Partner.');
        yield new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Ich waere jetzt ueberhaupt nicht ueberrascht, wenn', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'Sie gerade aus diesen Gruenden besonders sicher sein moechten,', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'den richtigen Anbieter gefunden zu haben', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
        ]]));

        // Few-Shot Example 4 (from doc example #19)
        yield new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Verkaeufer. Die Kunden haben Bedenken: wollen sicher gehen dass alles stimmt.');
        yield new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Sie sind ein Mensch, der sich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'gerne ueberzeugen laesst, wenn er sich sicher sein kann,', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass unterm Strich wirklich alles stimmt', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
        ]]));

        // Few-Shot Example 5 (from doc example #34 — complex multi-sentence)
        yield new Message('user', 'Generiere unbestreitbare Wirklichkeiten fuer einen Produktanbieter. Die Kunden haben Bedenken: warum gerade dieser Anbieter.');
        yield new Message('assistant', json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vielleicht', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'sind Sie bereits gespannt, was wir Ihnen alles zu bieten haben und weshalb Sie ausgerechnet bei uns kaufen sollten. Und unter Umstaenden sind wir ja genau der richtige Partner fuer Sie, wenn wir es schaffen', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'alle Dinge, die Ihnen wichtig sind, besonders gut zu erfuellen', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'ist doch so, oder?', 'sort_order' => 3],
        ]]));
    }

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
}
```

**Important:** The `instructions()` method embeds the script context directly. Read `docs/venditorix-nk-pos-stufe-01-aufwaermphase.md` to verify all 41 Startsequenzen and Few-Shot examples are accurate. The umlauts in instructions use ae/oe/ue to avoid encoding issues in heredoc strings — verify this works with DeepSeek.

**Step 4: Run test to verify it passes**

```bash
php artisan test --compact --filter=Stage01WarmUpAgentTest
```

Expected: All tests PASS.

**Step 5: Commit**

```bash
git add app/Ai/Agents/Stage01WarmUpAgent.php tests/Feature/Ai/Stage01WarmUpAgentTest.php
git commit -m "feat: add Stage01WarmUpAgent with A+B+C+D syntax and few-shot examples"
```

---

## Task 4: ScriptOrchestratorAgent

**Files:**
- Create: `app/Ai/Agents/ScriptOrchestratorAgent.php`
- Test: `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

**Step 1: Write the failing test**

Create `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`:

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Models\Script;

test('orchestrator resolves Stage01WarmUpAgent for stage 1', function () {
    $script = Script::factory()->create();
    $orchestrator = new ScriptOrchestratorAgent;

    $agent = $orchestrator->resolveAgent($script, 1);

    expect($agent)->toBeInstanceOf(Stage01WarmUpAgent::class)
        ->and($agent->script->id)->toBe($script->id);
});

test('orchestrator throws for unimplemented stage numbers', function () {
    $script = Script::factory()->create();
    $orchestrator = new ScriptOrchestratorAgent;

    $orchestrator->resolveAgent($script, 2);
})->throws(InvalidArgumentException::class, 'Stage 2 agent not implemented');

test('orchestrator generate returns blocks array', function () {
    $script = Script::factory()->create([
        'industry' => 'Versicherung',
        'product' => 'Lebensversicherung',
        'customer_concerns' => ['Zu teuer'],
    ]);

    Stage01WarmUpAgent::fake([
        json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]]),
    ]);

    $orchestrator = new ScriptOrchestratorAgent;
    $blocks = $orchestrator->generate($script, 1);

    expect($blocks)->toBeArray()
        ->toHaveCount(4)
        ->and($blocks[0]['block_type'])->toBe('A')
        ->and($blocks[3]['block_type'])->toBe('D');

    Stage01WarmUpAgent::assertPrompted();
});
```

**Step 2: Run test to verify it fails**

```bash
php artisan test --compact --filter=ScriptOrchestratorAgentTest
```

Expected: FAIL — class `App\Ai\Agents\ScriptOrchestratorAgent` not found.

**Step 3: Write the ScriptOrchestratorAgent**

Create `app/Ai/Agents/ScriptOrchestratorAgent.php`:

```php
<?php

namespace App\Ai\Agents;

use App\Models\Script;
use InvalidArgumentException;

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

    /**
     * @return array<int, array{block_type: string, label: string, content: string, sort_order: int}>
     */
    public function generate(Script $script, int $stageNumber): array
    {
        $agent = $this->resolveAgent($script, $stageNumber);

        $response = $agent->prompt(
            "Generiere die Bausteine fuer Stufe {$stageNumber} basierend auf dem Kontext im System-Prompt."
        );

        return $response['blocks'];
    }
}
```

**Step 4: Run test to verify it passes**

```bash
php artisan test --compact --filter=ScriptOrchestratorAgentTest
```

Expected: All 3 tests PASS.

**Step 5: Commit**

```bash
git add app/Ai/Agents/ScriptOrchestratorAgent.php tests/Feature/Ai/ScriptOrchestratorAgentTest.php
git commit -m "feat: add ScriptOrchestratorAgent to resolve and coordinate stage agents"
```

---

## Task 5: Migrate GenerateScriptStage Job

**Files:**
- Modify: `app/Jobs/GenerateScriptStage.php`
- Modify: `tests/Feature/Jobs/GenerateScriptStageTest.php`

**Step 1: Update the test first**

Replace the contents of `tests/Feature/Jobs/GenerateScriptStageTest.php`:

```php
<?php

use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Models\Script;
use App\Models\ScriptStage;

test('job generates blocks for a script stage', function () {
    Stage01WarmUpAgent::fake([
        json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Anbieter nur an Provision denken', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]]),
    ]);

    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
    ]);

    GenerateScriptStage::dispatchSync($stage);

    $stage->refresh();
    $script->refresh();

    expect($stage->blocks)->toHaveCount(4)
        ->and($stage->status)->toBe(StageStatus::Generated)
        ->and($stage->generated_text)->not->toBeNull()
        ->and($script->status)->toBe(ScriptStatus::Complete);
});

test('job sets error status on failure', function () {
    // Stage 99 is not implemented — will throw InvalidArgumentException
    $script = Script::factory()->create();
    $stage = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 99,
    ]);

    try {
        GenerateScriptStage::dispatchSync($stage);
    } catch (\Throwable) {
        // Expected
    }

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Error);
});
```

**Step 2: Run test to verify it fails**

```bash
php artisan test --compact --filter=GenerateScriptStageTest
```

Expected: FAIL — job still uses `AiProviderManager`.

**Step 3: Update the job**

Modify `app/Jobs/GenerateScriptStage.php` to use `ScriptOrchestratorAgent` instead of `AiProviderManager`:

```php
<?php

namespace App\Jobs;

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Models\ScriptStage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateScriptStage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ScriptStage $stage,
    ) {}

    public function handle(ScriptOrchestratorAgent $orchestrator): void
    {
        $script = $this->stage->script;

        $this->stage->update(['status' => StageStatus::Generating]);

        try {
            $blocks = $orchestrator->generate($script, $this->stage->stage_number);

            foreach ($blocks as $blockData) {
                $this->stage->blocks()->create($blockData);
            }

            $generatedText = $this->stage->blocks()
                ->orderBy('sort_order')
                ->pluck('content')
                ->implode(' ');

            $this->stage->update([
                'status' => StageStatus::Generated,
                'generated_text' => $generatedText,
            ]);

            $allStagesReady = $script->stages()
                ->whereNotIn('status', [StageStatus::Generated->value, StageStatus::Edited->value])
                ->doesntExist();

            $script->update([
                'status' => $allStagesReady ? ScriptStatus::Complete : ScriptStatus::Draft,
            ]);
        } catch (\Throwable $e) {
            Log::error('Stage generation failed', [
                'stage_id' => $this->stage->id,
                'error' => $e->getMessage(),
            ]);

            $this->stage->update(['status' => StageStatus::Pending]);
            $script->update(['status' => ScriptStatus::Error]);

            throw $e;
        }
    }
}
```

**Step 4: Run test to verify it passes**

```bash
php artisan test --compact --filter=GenerateScriptStageTest
```

Expected: Both tests PASS.

**Step 5: Commit**

```bash
git add app/Jobs/GenerateScriptStage.php tests/Feature/Jobs/GenerateScriptStageTest.php
git commit -m "refactor: migrate GenerateScriptStage job from AiProviderManager to ScriptOrchestratorAgent"
```

---

## Task 6: Migrate Show Component (regenerateBlock)

**Files:**
- Modify: `app/Livewire/Scripts/Show.php:150-169`

**Step 1: Update the regenerateBlock method**

The `Show` component at lines 150-169 uses `AiProviderManager` for `regenerateBlock()`. For now, since we are only implementing Stage 1 and the `regenerateBlock` feature is a separate concern from stage generation, replace it with a simplified approach that re-prompts the stage agent for a single block.

Modify `app/Livewire/Scripts/Show.php`:

Remove the `use App\Services\Ai\AiProviderManager;` import (line 10) and replace the `regenerateBlock` method (lines 150-169) with:

```php
public function regenerateBlock(int $blockId): void
{
    $block = StageBlock::findOrFail($blockId);
    abort_unless($block->stage->script_id === $this->script->id, 403);

    $orchestrator = app(\App\Ai\Agents\ScriptOrchestratorAgent::class);
    $agent = $orchestrator->resolveAgent($this->script, $block->stage->stage_number);

    $response = $agent->prompt(
        "Schreibe den folgenden Baustein neu. Baustein-Typ: {$block->block_type} ({$block->label}). Bisheriger Text: \"{$block->content}\". Generiere eine neue, verbesserte Version."
    );

    $blocks = $response['blocks'];
    $matchingBlock = collect($blocks)->firstWhere('block_type', $block->block_type);

    $block->update([
        'content' => $matchingBlock ? $matchingBlock['content'] : $blocks[0]['content'],
        'is_user_edited' => false,
    ]);

    $block->stage->update([
        'generated_text' => $block->stage->blocks()->orderBy('sort_order')->pluck('content')->implode(' '),
    ]);

    unset($this->blocks, $this->preview, $this->stageCards);
}
```

**Step 2: Run the StageEditor tests to verify nothing broke**

```bash
php artisan test --compact --filter=StageEditorTest
```

Expected: All tests PASS. The `regenerateStage` test uses Queue::fake so it doesn't actually call the agent. The `regenerateBlock` test doesn't exist yet in StageEditorTest (it's only called via the UI).

**Step 3: Commit**

```bash
git add app/Livewire/Scripts/Show.php
git commit -m "refactor: migrate Show component regenerateBlock from AiProviderManager to ScriptOrchestratorAgent"
```

---

## Task 7: Migrate FullFlowTest

**Files:**
- Modify: `tests/Feature/Scripts/FullFlowTest.php`

**Step 1: Update FullFlowTest**

Replace the contents of `tests/Feature/Scripts/FullFlowTest.php`:

```php
<?php

use App\Ai\Agents\ScriptOrchestratorAgent;
use App\Ai\Agents\Stage01WarmUpAgent;
use App\Enums\ScriptStatus;
use App\Enums\StageStatus;
use App\Jobs\GenerateScriptStage;
use App\Livewire\Scripts\Show;
use App\Models\Script;
use App\Models\ScriptStage;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;

test('full flow: create script, generate stage, edit block', function () {
    Bus::fake([GenerateScriptStage::class]);
    $user = User::factory()->create();
    $this->actingAs($user);

    // Step 1: Create script via wizard
    Livewire::test(\App\Livewire\Scripts\Create::class)
        ->set('name', 'Integration Test Script')
        ->set('industry', 'Versicherung')
        ->set('product', 'Lebensversicherung')
        ->set('targetAudience', 'Privatpersonen')
        ->set('customerConcerns', "Zu teuer\nNur Provision")
        ->call('generate')
        ->assertRedirect();

    $script = Script::first();
    expect($script)->not->toBeNull();
    expect($script->status)->toBe(ScriptStatus::Generating);

    Bus::assertDispatched(GenerateScriptStage::class);

    // Step 2: Run the generation job directly with faked agent
    Stage01WarmUpAgent::fake([
        json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'dass Versicherungen zu teuer sind', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]]),
    ]);

    $stage = $script->stages->first();
    $job = new GenerateScriptStage($stage);
    $job->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    $stage->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
    expect($stage->status)->toBe(StageStatus::Generated);
    expect($stage->blocks)->toHaveCount(4);

    // Step 3: View cockpit
    $this->get(route('scripts.show', $script))
        ->assertOk()
        ->assertSee('Integration Test Script')
        ->assertSee('Aufwärmphase');

    // Step 4: Edit a block via stage flyout
    $block = $stage->blocks->first();
    Livewire::test(Show::class, ['script' => $script])
        ->call('openStage', $stage->id)
        ->assertSee($block->content)
        ->call('saveBlock', $block->id, 'Mein eigener Text')
        ->assertHasNoErrors();

    $block->refresh();
    expect($block->content)->toBe('Mein eigener Text');
    expect($block->is_user_edited)->toBeTrue();
});

test('script stays draft when not all stages are generated', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Stage01WarmUpAgent::fake([
        json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Vermutlich', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'haben Sie erlebt', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'oder?', 'sort_order' => 3],
        ]]),
        json_encode(['blocks' => [
            ['block_type' => 'A', 'label' => 'Startsequenz', 'content' => 'Möglicherweise', 'sort_order' => 0],
            ['block_type' => 'B', 'label' => 'Wahrnehmung', 'content' => 'kennen Sie das', 'sort_order' => 1],
            ['block_type' => 'C', 'label' => 'Volksglaubenssatz', 'content' => 'Test 2', 'sort_order' => 2],
            ['block_type' => 'D', 'label' => 'Bestaetigungstag', 'content' => 'nicht wahr?', 'sort_order' => 3],
        ]]),
    ]);

    $script = Script::factory()->generating()->create([
        'user_id' => $user->id,
    ]);

    $stage1 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1,
        'status' => StageStatus::Pending,
    ]);
    $stage2 = ScriptStage::factory()->create([
        'script_id' => $script->id,
        'stage_number' => 1, // Use stage 1 for both since only stage 1 agent exists
        'status' => StageStatus::Pending,
    ]);

    // Generate only stage 1
    $job = new GenerateScriptStage($stage1);
    $job->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Draft);

    // Now generate stage 2
    $job2 = new GenerateScriptStage($stage2);
    $job2->handle(app(ScriptOrchestratorAgent::class));

    $script->refresh();
    expect($script->status)->toBe(ScriptStatus::Complete);
});
```

**Step 2: Run the full flow test**

```bash
php artisan test --compact --filter=FullFlowTest
```

Expected: All tests PASS.

**Step 3: Commit**

```bash
git add tests/Feature/Scripts/FullFlowTest.php
git commit -m "refactor: migrate FullFlowTest from AiProviderManager to Agent::fake()"
```

---

## Task 8: Delete Legacy AI Provider Code

**Files:**
- Delete: `app/Contracts/AiProvider.php`
- Delete: `app/Services/Ai/DeepSeekProvider.php`
- Delete: `app/Services/Ai/FakeProvider.php`
- Delete: `app/Services/Ai/AiProviderManager.php`
- Delete: `app/Providers/AiServiceProvider.php`
- Delete: `tests/Unit/Services/Ai/AiProviderManagerTest.php`
- Delete: `tests/Feature/DeepSeekProviderTest.php`
- Modify: `bootstrap/providers.php` (remove AiServiceProvider)

**Step 1: Remove the AiServiceProvider from bootstrap/providers.php**

Edit `bootstrap/providers.php` to remove the `App\Providers\AiServiceProvider::class` line:

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\FortifyServiceProvider::class,
];
```

**Step 2: Delete legacy files**

```bash
rm app/Contracts/AiProvider.php
rm app/Services/Ai/DeepSeekProvider.php
rm app/Services/Ai/FakeProvider.php
rm app/Services/Ai/AiProviderManager.php
rm app/Providers/AiServiceProvider.php
rm tests/Unit/Services/Ai/AiProviderManagerTest.php
rm tests/Feature/DeepSeekProviderTest.php
```

**Step 3: Run the full test suite**

```bash
php artisan test --compact
```

Expected: ALL tests pass. No remaining references to deleted classes.

If any test fails due to lingering references, search for remaining usages:

```bash
grep -r "AiProviderManager\|AiProvider\|FakeProvider\|DeepSeekProvider\|AiServiceProvider" app/ tests/ bootstrap/ config/ --include="*.php" -l
```

**Step 4: Commit**

```bash
git add -A
git commit -m "refactor: remove legacy AiProvider system (replaced by Laravel AI SDK agents)"
```

---

## Task 9: Run Pint and Final Verification

**Step 1: Run Pint formatter**

```bash
vendor/bin/pint --dirty --format agent
```

Fix any formatting issues.

**Step 2: Run full test suite one more time**

```bash
php artisan test --compact
```

Expected: ALL tests pass.

**Step 3: Commit if Pint made changes**

```bash
git add -A
git commit -m "style: apply Pint formatting to new agent files"
```

---

## Summary of All Files

### Created (7 files):
- `app/Ai/Agents/StageAgent.php`
- `app/Ai/Agents/Stage01WarmUpAgent.php`
- `app/Ai/Agents/ScriptOrchestratorAgent.php`
- `database/migrations/xxxx_add_embedding_to_stage_blocks_table.php`
- `tests/Feature/Ai/StageAgentTest.php`
- `tests/Feature/Ai/Stage01WarmUpAgentTest.php`
- `tests/Feature/Ai/ScriptOrchestratorAgentTest.php`

### Modified (5 files):
- `app/Models/StageBlock.php` (embedding cast)
- `app/Jobs/GenerateScriptStage.php` (AiProviderManager -> ScriptOrchestratorAgent)
- `app/Livewire/Scripts/Show.php` (regenerateBlock migration)
- `tests/Feature/Jobs/GenerateScriptStageTest.php` (Agent::fake)
- `tests/Feature/Scripts/FullFlowTest.php` (Agent::fake)

### Deleted (7 files):
- `app/Contracts/AiProvider.php`
- `app/Services/Ai/DeepSeekProvider.php`
- `app/Services/Ai/FakeProvider.php`
- `app/Services/Ai/AiProviderManager.php`
- `app/Providers/AiServiceProvider.php`
- `tests/Unit/Services/Ai/AiProviderManagerTest.php`
- `tests/Feature/DeepSeekProviderTest.php`

### Unchanged but affected:
- `bootstrap/providers.php` (remove AiServiceProvider line)
