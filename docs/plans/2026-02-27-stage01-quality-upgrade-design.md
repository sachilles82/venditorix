# Design: Stage01 Quality Upgrade — "Spuerbar Premium"

**Datum:** 2026-02-27
**Status:** Approved
**Vorgaenger:** `2026-02-26-empathy-first-stage01-v4-design.md`

---

## Problemanalyse

Stage01 produziert trotz vorhandener Guardrails (ABCD-Struktur, Staffelung, D-Variation) keine spuerbar bessere Qualitaet. Die Root Causes sind:

1. **Empathy-Kernel wirkt nicht deterministisch:** `empathy_kernel_snapshot` und `empathy_kernel_hash` werden vom Orchestrator erzeugt, aber nicht in `ScriptStage` persistiert. Der `QualityEvaluatorAgent` erhaelt den Kernel nie → Mirror-Token- und Longing-Checks laufen nicht.
2. **Belief-Coverage pro Layer fehlt:** User waehlt oft nur Values-Beliefs → Environment/Experience werden deduziert → generische Wirklichkeiten.
3. **Sprachliche Leaks ohne deterministische Gegenchecks:** Doppel-Hinges ("da weil"), B-Starter-Overlap ("Wahrscheinlich Sie kennen das"), Klischee-Szenen, Berater-Sprech in C.
4. **ReframeLogic-Output enthaelt Hinge-Woerter und Nominalisierungen:** Stage01 kopiert unbewusst → "denn weil" und Berater-Sprech in C.

---

## Design-Sektionen

### Sektion 1: Kernel-Persistierung & Evaluator-Integration

**Aenderungen:**

**A) GenerateScriptStage Job — Kernel frueh speichern:**
- Nach Orchestrator-Run, BEVOR validate/certify aufgerufen wird:
  - `stage->update(['empathy_kernel_snapshot' => $result['empathy_kernel'], 'empathy_kernel_hash' => $result['empathy_kernel_hash']])`
- Damit ist der Kernel "Single Source of Truth" fuer alle nachfolgenden Schritte.

**B) certifyBlocks() — Kernel aus Stage-Snapshot lesen:**
- `certifyBlocks()` laedt Kernel IMMER aus `$stage->empathy_kernel_snapshot` (nicht aus Job-State).
- Uebergibt Kernel an `QualityEvaluatorAgent`-Konstruktor.
- Damit werden `mirror_token_b` und `longing_hinge_c` Checks aktiv.

**C) Empathy-Repair-Hints — nur bei konkretem Check-Fail:**
- Repair-Hints nur generieren, wenn spezifischer Kernel-Check failt:
  - MirrorTokenCheck fail → "nutze 1 MirrorToken in B"
  - LongingCheck fail → "nutze Longing-Cluster X in C"
  - SceneAnchorCheck fail → "verwende SceneAnchor Y"
- Hints sind pro `example_index` / Layer (nicht pauschal).

**D) Kernel-Persistierungs-Guardrail:**
- Wenn `empathy_map_id` gesetzt aber `empathy_kernel_snapshot` nach Orchestrator null:
  - Setze `policy_audit.meta.kernel_missing = true`
  - Harte Warnung im Correction-Feedback
  - Optional: Score-Cap oder "premium disabled" Flag

**Acceptance Criteria:**
- `policy_audit.checks` enthaelt `mirror_token_b` + `longing_hinge_c` (wenn Kernel vorhanden)
- `empathy_kernel_snapshot` ist nie null, wenn `empathy_map_id` gesetzt ist
- Kernel-Hash in DB stimmt mit Kernel-Content ueberein

---

### Sektion 2: Belief-Coverage pro Layer (Suggest + Confirm)

**Problem:** User waehlt nur Values-Beliefs → 2/3 Wirklichkeiten werden generisch deduziert.

**A) UI-Aenderung in Scripts/Create — 3 explizite Layer-Slots:**
- Statt flacher Belief-Chip-Liste → 3 Slots: Environment, Experience, Values
- Jeder Slot zeigt:
  - Aktuell gewaehlter Belief (aus Library)
  - Wenn EmpathyMap verknuepft und Slot leer: "Vorschlag aus EmpathyMap" Button
  - User kann: Uebernehmen, Bearbeiten, oder eigenen Library-Belief waehlen

**B) Neuer Service: EmpathyBeliefSuggester (regelbasiert V1):**
- Extrahiert pro Layer den hoechst-priorisierten Pain/Barrier/Gain aus EmpathyMap
- Formatiert als Belief-Satz (kein LLM-Call in V1)
- Environment: aus `pains` + `sees` → "Was der Markt dem Kunden zeigt"
- Experience: aus `barriers` + `hears` + `says_does` → "Was der Kunde selbst erlebt"
- Values: aus `gains` + `decision_criteria` + `thinks_feels` → "Was dem Kunden wichtig ist"

**C) Selektions-Prioritaet im Orchestrator:**
1. `user_confirmed` Belief pro Layer (Library oder aus Suggestion uebernommen)
2. `empathy_suggestion` pro Layer (wenn User nichts bestaetigt hat, aber EmpathyMap vorhanden)
3. `deduced` durch AI (wenn beides fehlt, markiert mit `is_deduced: true`)

**D) SelectionMeta auf Blocks:**
- Jeder StageBlock erhaelt `belief_source`: `user_confirmed | empathy_suggestion | deduced`
- UI-Warnung wenn < 3 Layer abgedeckt (kein harter Block)

**Acceptance Criteria:**
- Scripts/Create zeigt 3 Layer-Slots
- Suggestion-Button generiert Belief aus EmpathyMap-Daten
- SelectionMeta (`belief_source`) wird auf jedem Block persistiert
- Deduzierte Blocks sind als `is_deduced=true` sichtbar markiert

---

### Sektion 3: Stage01 Instruction Pack (Sprach-Guardrails)

**Neue Hard Constraints im Stage01-Prompt:**

**A-Block (Startsequenz):**
- Max 1-3 Woerter, nur Starter (Vermutlich/Wahrscheinlich/Vielleicht)

**B-Block (Wahrnehmung/Szene):**
- Startet SOFORT mit Szene/Handlung, keine zweite Einleitung
- Verboten als B-Start: "Kennen Sie das", A-Starter-Wiederholung
- KEIN Scharnierwort (weil/denn/da) in B
- Wenn Kernel: GENAU 1 Scene Anchor passend zum Layer + 1 Mirror Token
- Wenn kein Kernel: GENAU 1 branchenspezifisches Mikro-Detail (kein Klischee)
- Klischee-Blacklist: Wohnzimmer, Vertrag auf dem Tisch, etc.

**C-Block (Volksglaubenssatz):**
- MUSS mit GENAU EINEM Hinge starten (weil ODER denn ODER da)
- Insgesamt nur 1 Hinge, keine Doppel-Hinges
- Alltagssprachlich, Akademik-Blacklist (Werthaltigkeit, Souveraenitaet, etc.)
- Wenn Kernel: mindestens 1 Longing/Gain passend zum Layer
- Longing-Woerter duerfen sich ueber 3 Wirklichkeiten NICHT wiederholen

**D-Block (Bestaetigungstag):**
- 1-4 Woerter, variiert ueber Wirklichkeiten

**Self-Check im Prompt:**
- 7-Punkte Checkliste die das Modell vor Ausgabe durchgeht

**Repair-Mode (Correction Loop):**
- Minimale Reparatur pro example_index
- Natuerlichsprachliche Hints mit `preserve`-Array
- Kein PHP/Regex-Code an die AI

**Few-Shot Policy:**
- Mindestens 2 kontrastierende Beispiele (anderer Kanal/Branche)
- ODER StageLibraryExamples dynamisch nach industry/product/speechCategory

**Acceptance Criteria:**
- Stage01-Prompt enthaelt alle Hard Constraints als klare Regeln
- Self-Check Block ist im Prompt vorhanden
- Repair-Hints sind natuerlichsprachlich, pro example_index, mit preserve-Array

---

### Sektion 4: ReframeLogic Output-Split

**Problem:** Einzelner `suggestion`-String enthaelt Hinge-Woerter und Nominalisierungen → Stage01 kopiert → "denn weil" und Berater-Sprech.

**A) ReframeLogicAgent Schema-Aenderung:**

Alt: `{ belief_kern, gegenteil, naturgesetz_prinzip, suggestion }`
Neu: `{ belief_kern, gegenteil, naturgesetz_prinzip, principle, folk_rule }`

- `principle`: Hinge-frei, max 16 Woerter, 1 Verb, wenig Nominalisierungen.
  Beschreibt Wert-Lift als Zustand.
- `folk_rule`: Stammtisch-Deutsch, alltagssprachlich, ohne Berater-Woerter.
  Wie ein Sprichwort.

**B) Prompt-Constraints fuer ReframeLogicAgent:**
- `principle` und `folk_rule` KEIN Hinge-Wort (weil/denn/da)
- `folk_rule` KEINE Woerter aus Akademik-Blacklist
- Beide max 20 Woerter
- `folk_rule` darf max 3 Inhaltswoerter aus `principle` wiederholen (No-overlap)
- Keine "C-Schablonen"-Phrasenmuster ("echte X entsteht", "bedeutet, dass")

**C) Migration:**
- `Belief.positive_reframe_logic`: String → JSON `{principle, folk_rule, reframe_version}`
- `reframe_version: "v2"` fuer Versionierung
- Bestehende Beliefs: Enrichment-Check auf `reframe_version` statt `empty()`
- Re-Enrichment bei naechstem Generate-Run automatisch (wenn version < v2)

**D) Nutzung in Stage01:**
- `folk_rule` als Richtungs-Impuls fuer C (nicht woertlich uebernehmen)
- `principle` als Kontroll-Referenz fuer Self-Check

**Acceptance Criteria:**
- ReframeLogicAgent gibt `{principle, folk_rule}` statt `{suggestion}` aus
- Beide Outputs sind hinge-frei
- Migration laeuft ohne Datenverlust
- Stage01-Prompt referenziert `folk_rule` und `principle` korrekt

---

### Sektion 5: BenchmarkQualityChecker Erweiterungen

**Architektur-Entscheidung: Single Source of Truth**

- Alle Regel-Checks leben in EINER Implementierung (PolicyAudit / validateWirklichkeiten)
- BenchmarkQualityChecker setzt Hard-Caps durch Lesen von `policy_audit.checks`, NICHT durch eigene Regex
- Beispiel: `policy_audit.checks.hinge_in_b.passed == false` → cap formeltreue auf 2.0

**Neue Checks (additiv zu bestehenden):**

| Check | Prueft | Fail-Bedingung | Hard-Cap |
|---|---|---|---|
| `single_hinge_in_c` | C allein | Hinge-Count in C ≠ 1 | formeltreue max 2.0 |
| `hinge_in_b` | B allein | B enthaelt Hinge-Wort | formeltreue max 2.0 |
| `c_starts_with_hinge` | C-Start | C beginnt nicht mit Hinge | formeltreue max 2.0 |
| `b_starter_overlap` | B-Start | B beginnt mit A-Starter-Wort | natuerlichkeit max 2.0 |
| `scene_cliche` | B-Inhalt | Klischee-Pattern + kein used_scene_anchor | natuerlichkeit max 2.5 |
| `akademik_in_c` | C-Inhalt | Akademik-Blacklist Match | natuerlichkeit max 2.0 |
| `longing_uniqueness` (V2) | Alle C-Bloecke | Gleiches Longing in allen 3 | Warnung (kein Hard-Cap) |

**Scene-Anchor Meta (fuer scene_cliche Fairness):**

Stage01 gibt pro Wirklichkeit aus: `used_scene_anchor: {layer, ort, handlung, gegenstand}`
- Gespeichert in StageBlock meta (oder eigenes Feld)
- scene_cliche Check: Klischee erlaubt NUR wenn `used_scene_anchor` es explizit enthaelt
- Ohne Anchor-Meta: Klischee ist immer Fail

**Repair-Hint-Struktur:**
```json
{
  "check": "hinge_in_b",
  "example_index": 0,
  "layer": "environment",
  "hint": "Entferne 'da' aus B. C beginnt stattdessen mit 'weil'.",
  "preserve": ["mirror_token", "no_hinge_in_b", "layer_dramaturgie"]
}
```

**Acceptance Criteria:**
- Alle 6 neuen Checks laufen und erscheinen in policy_audit
- Hard-Caps werden aus policy_audit gelesen (keine doppelte Regex)
- used_scene_anchor wird pro Block gespeichert
- Repair-Hints sind natuerlichsprachlich mit preserve-Array

---

## Implementierungs-Reihenfolge (Impact-First)

1. **Sektion 1** — Kernel-Persistierung (groesster Blocker, enablet alles andere)
2. **Sektion 4** — ReframeLogic Split (entschaerft Berater-Sprech-Quelle)
3. **Sektion 3** — Stage01 Instruction Pack (Prompt-Upgrade)
4. **Sektion 5** — BenchmarkQualityChecker Erweiterungen (deterministische Sicherung)
5. **Sektion 2** — Belief-Coverage UI (UX-Verbesserung, braucht Frontend-Arbeit)

---

## Betroffene Dateien (geschaetzt)

### Sektion 1
- `app/Jobs/GenerateScriptStage.php` — Kernel-Persistierung + certifyBlocks Kernel-Uebergabe
- `app/Ai/Agents/QualityEvaluatorAgent.php` — Kernel als Konstruktor-Parameter

### Sektion 2
- `app/Livewire/Scripts/Create.php` — 3-Slot UI + Suggestion-Button
- `resources/views/livewire/scripts/create.blade.php` — Layer-Slots UI
- `app/Services/EmpathyBeliefSuggester.php` — Neuer Service (regelbasiert)
- `app/Ai/Agents/ScriptOrchestratorAgent.php` — SelectionMeta + Prioritaetslogik

### Sektion 3
- `app/Ai/Agents/Stage01WarmUpAgent.php` — Instruction Pack + Self-Check + Repair-Mode
- `app/Ai/Agents/StageAgent.php` — Shared instruction builders (falls noetig)

### Sektion 4
- `app/Ai/Agents/ReframeLogicAgent.php` — Schema + Prompt-Constraints
- `app/Models/Belief.php` — Cast-Aenderung (String → JSON)
- Migration: `positive_reframe_logic` Column-Type aendern

### Sektion 5
- `app/Services/BenchmarkQualityChecker.php` — Hard-Caps aus policy_audit lesen
- `app/Ai/Agents/QualityEvaluatorAgent.php` — Neue Checks + policy_audit Struktur
- `app/Ai/Agents/Stage01WarmUpAgent.php` — used_scene_anchor Output
- `app/Models/StageBlock.php` — used_scene_anchor Meta-Feld
- Migration: StageBlocks meta/scene_anchor Feld

---

## Risiken

1. **ReframeLogic Migration:** Bestehende Beliefs verlieren temporaer ihre Reframe-Logik bis zum Re-Enrichment. Mitigierung: Re-Enrichment automatisch beim naechsten Generate-Run.
2. **Few-Shot Beispiele:** Aktuelle StageLibraryExamples muessen an neue Regeln angepasst werden (kein Hinge in B, etc.). Mitigierung: Beispiele validieren/updaten als Teil von Sektion 3.
3. **Over-Repair:** Zu viele Validator-Checks koennten Correction-Loop in Endlosschleife treiben. Mitigierung: Max 2 Correction-Attempts bleibt bestehen, Repair-Hints sind minimal.
