# Gap-Analyse: Code vs. Anleitung Unbestreitbare Wirklichkeiten

**Datum:** 2026-02-27
**Referenz:** `docs/analyse/Anleitung_Unbestreitbare_Wirklichkeiten_Dokumentation.txt`
**Methode:** 5 Spezialisten-Team (Input-Pipeline, ABCD-Komposition, Validierung/Checker, FewShots/Config, Pipeline-Flow)

---

## Executive Summary

Die Stage01-Implementierung ist **strukturell solide** — das ABCD-Schema, Hard-Constraints, Policy-Audit und Correction-Loop sind funktionsfähig. Allerdings gibt es **kritische Integrationslücken** in der Pipeline, die verhindern, dass der dokumentierte Workflow vollständig zum Tragen kommt.

| Kategorie | Implementiert | Teilweise | Fehlt |
|-----------|:---:|:---:|:---:|
| Input-Pipeline (5 Quellen) | 3 | 1 | 1 |
| ABCD-Komposition (16 Regeln) | 13 | 2 | 1 |
| Validierung/Checker (12 Checks) | 10 | 2 | 0 |
| FewShots/Mappings | 4 | 2 | 3 |
| Pipeline-Flow (End-to-End) | 8 | 1 | 3 |

---

## KRITISCHE GAPS (Prio 1 — blockieren korrekte Funktion)

### GAP-K1: `customer_need` wird NICHT gespeichert
- **Quelle:** Pipeline-Flow-Analyst
- **Ort:** `app/Livewire/Scripts/Create.php` → `Script.create()` speichert kein `customer_need`
- **Auswirkung:** ReframeLogicAgent erhält `$need = NULL` → Beliefs nicht need-spezifisch enriched → C-Teil-Phrasen ohne Need-Kompass
- **Doku fordert:** CustomerNeed steuert C-Phrasen (Sicherheit→"wenn man weiss", Profit→"wenn's sich rechnet", etc.)
- **Fix:** customer_need im Create-Formular erfassen oder aus Kontext deduzieren

### GAP-K2: 3 Agents sind toter Code (nie aufgerufen in Pipeline)
- **Quelle:** Pipeline-Flow-Analyst
- **Betroffene Agents:**
  - `EmpathyBeliefDistiller` — existiert, wird NIRGENDS aufgerufen
  - `EmpathyFusionAgent` — existiert, wird NIRGENDS aufgerufen
  - `EmpathyMapAnalysisAgent` — nur in `EmpathyMaps/Show.php`, NICHT in Script-Pipeline
- **Doku fordert:** EmpathyBeliefDistiller soll Beliefs aus EmpathyMap destillieren (Sektion 2.4)
- **Fix:** Agents in ScriptOrchestratorAgent.generate() einbinden oder bewusst als optional markieren

### GAP-K3: `belief_source` Feld fehlt im Output-Schema
- **Quelle:** ABCD-Komposition-Analyst
- **Ort:** `Stage01WarmUpAgent.php` → schema() hat kein `belief_source` Feld
- **Doku fordert:** "Priorität: user_confirmed > empathy_suggestion > deduced" nachvollziehbar
- **Auswirkung:** QualityEvaluator kann nicht validieren ob Belief richtig gequellt ist
- **Fix:** Schema um `belief_source: enum(['user_confirmed', 'empathy_suggestion', 'deduced'])` ergänzen

### GAP-K4: DramaturgieProfile nicht im Stage01 Prompt
- **Quelle:** Input-Pipeline-Analyst
- **Ort:** `Stage01WarmUpAgent.php:49-59` lädt nur `a_staffelung` + `d_variation`
- **Doku fordert:** Pro-Layer Dramaturgie (psychologischeFunktion, bFokus, cSprachcharakter)
- **Fix:** `DramaturgieProfile::allLayersPrompt()` in instructions() einbinden

---

## HOHE GAPS (Prio 2 — beeinträchtigen Qualität)

### GAP-H1: B-Teil Semantik-Drift ("Innere Regung" vs. "Filmbare Szene")
- **Quelle:** ABCD-Komposition-Analyst
- **Doku sagt:** B = Trigger + Mikrodetail + *innere Regung*
- **Code macht:** Kamera-Regel → NUR filmbare Szenen, mentale Verben VERBOTEN
- **Bewertung:** Code-Innovation ist vermutlich besser, aber Dokumentation und Code sind inkonsistent
- **Fix:** Doku aktualisieren ODER Prompt-Kommentar: "Wir nutzen Kamera-Regel statt innere Regung"

### GAP-H2: empathy_triade fehlt in FewShots
- **Quelle:** ABCD-Komposition-Analyst
- **Ort:** `Stage01WarmUpAgent.php` Zeile 765-1220
- **Problem:** Schema fordert empathy_triade (fear_used, longing_used, doubt_used, mirror_token_used), aber FewShots zeigen diese Felder NICHT
- **Auswirkung:** KI lernt falsche Struktur wenn EmpathyKernel vorhanden
- **Fix:** fallbackFewShots() und loadLayerAwareExamples() um empathy_triade ergänzen

### GAP-H3: Form-Only Warnung nicht vor Pool-FewShots
- **Quelle:** FewShot/Config-Analyst
- **Ort:** Warnung existiert (Zeile 343-346), wird aber NICHT vor fallbackFewShots() injiziert
- **Doku fordert:** "Beispiele sind nur Form. Keine Orte/Gegenstände/Branchenwörter kopieren."
- **Fix:** Warnung auch in Pool-Output einfügen

### GAP-H4: Mood→Rhythmus-Mapping nicht verknüpft
- **Quelle:** FewShot/Config-Analyst
- **Problem:** `SalesTone::rhythmMap()` und `CustomerMood::hardConstraints()` existieren separat, aber keine explizite B/C/D-Längenvorgabe basierend auf Mood
- **Doku fordert:** Skeptisch=B:M/C:M, Genervt=B:S/C:S, etc. (7 Moods × 3 Layer)
- **Fix:** Verknüpfung in moodAmplificationInstruction() oder eigene Methode

### GAP-H5: psychological_layer Reihenfolge nur implizit
- **Quelle:** ABCD-Komposition-Analyst
- **Problem:** Reihenfolge environment→experience→values in Prompt erwähnt, aber KEINE Hard-Constraint Regel
- **Fix:** In blockHardConstraints(): "Wirklichkeit 1 MUSS environment sein"

---

## WICHTIGE GAPS (Prio 3 — Verbesserungen)

### GAP-W1: EmpathyMap Optional vs. Pflicht unklar
- Config sagt `required: true`, Schema erlaubt `null` (`empathy_map_id` nullable)
- **Fix:** Klären und konsistent machen

### GAP-W2: Null-Handling EmpathyKernelBuilder
- Kein Guard wenn EmpathyMap null → `null` wird an Stage01WarmUpAgent übergeben
- **Fix:** `$kernel = $script->empathyMap ? $builder->build(...) : null`

### GAP-W3: Dornen-Check nicht als dedizierter Policy-Check
- Nur in enforceHardCaps() (Phase 2 Sanitizer), nicht in policy_audit
- **Fix:** Dedizierte `checkDornen()` Methode wie andere 11 Checks

### GAP-W4: Channel→SceneAnchor-Mapping fehlt für Demo/Call
- POS und Telefon existieren, Demo/Call als Kategorie fehlt
- **Fix:** SpeechType.category() um 'demo' erweitern

### GAP-W5: Pool-Validierungs-Tests fehlen
- Guardrail-Tests prüfen nur generierte Outputs, nicht den FewShot-Pool selbst
- **Fix:** Pool-Szenarien mit spec-konform Checks testen

### GAP-W6: `checkLongingAndHingeInC()` falsch benannt
- Prüft nur Longing, nicht Hinge (das macht `checkSingleHingeInC()`)
- **Fix:** Umbenennen zu `checkLongingInC()`

### GAP-W7: Config-Keys teilweise ungenutzt
- `longing_clusters` nur in checkLongingAndHingeInC(), nicht im Prompt
- `d_variation` nicht pro-Layer differenziert im Prompt
- **Fix:** Prompt-Integration vervollständigen

---

## Pipeline-Flussdiagramm (IST-Zustand)

```
User → Create.php
  ├── Formular: industry, product, audience, channel, formality,
  │   customer_mood, sales_tone, fuchs_intensity, empathy_map_id
  ├── ❌ customer_need wird NICHT gespeichert
  └── Belief-Selection (manuell aus DB)
        ↓
Script.create() + ScriptStage(stage: 'stage01')
        ↓
GenerateScriptStage Job (queued, max 3 Attempts)
        ↓
ScriptOrchestratorAgent.generate()
  ├── enrichBeliefsWithReframeLogic() → ReframeLogicAgent
  │     └── ❌ $need = NULL (weil customer_need fehlt)
  ├── EmpathyKernelBuilder.build() → EmpathyKernel (wenn empathyMap vorhanden)
  │     └── ⚠️ Kein Null-Guard
  ├── selectBeliefs() (1 per Layer, scope-priority)
  ├── Selection Metadata (belief_source tracking)
  ├── ❌ EmpathyBeliefDistiller NICHT aufgerufen
  ├── ❌ EmpathyFusionAgent NICHT aufgerufen
  └── Stage01WarmUpAgent.prompt()
        ├── instructions() + scriptContext() + Kernel (conditional)
        ├── ❌ DramaturgieProfile NICHT eingebunden
        ├── schema() → ABCD-Blöcke + Meta
        │     └── ❌ belief_source Feld FEHLT
        ├── messages() → System + Few-Shots + User
        │     └── ⚠️ empathy_triade fehlt in Few-Shots
        └── transformResponse() → Blocks + Kernel Snapshot
              ↓
validateWirklichkeiten() — 11 Policy-Checks
  └── ⚠️ Dornen nur in HardCaps, nicht als Policy-Check
        ↓
QualityEvaluatorAgent + enforceHardCaps()
        ↓
IF failed AND attempt < 3:
  buildSpecRepairHints() + buildEmpathyRepairHints()
  RETRY generate()
        ↓
Script.stages[].blocks[] = fertig
```

---

## Empfohlene Reihenfolge der Behebung

| # | Gap | Aufwand | Impact |
|---|-----|---------|--------|
| 1 | **K1** customer_need in Create.php speichern | 1h | Schaltet Need-Mapping frei |
| 2 | **K4** DramaturgieProfile in Prompt einbinden | 1h | Layer-spezifische Qualität |
| 3 | **K3** belief_source ins Schema | 1h | Traceability |
| 4 | **H1** B-Teil Semantik dokumentieren | 0.5h | Konsistenz Doku↔Code |
| 5 | **H2** empathy_triade in FewShots | 1h | Korrekte KI-Beispiele |
| 6 | **H3** Form-Only Warnung vor Pool | 0.5h | Kopier-Schutz |
| 7 | **H5** Layer-Reihenfolge als Hard-Constraint | 0.5h | Determinismus |
| 8 | **K2** Tote Agents einbinden oder markieren | 2-4h | Pipeline-Vollständigkeit |
| 9 | **H4** Mood→Rhythmus verknüpfen | 2h | Feinsteuerung |
| 10 | **W1-W7** Wichtige Verbesserungen | 3-4h | Robustheit |

**Geschätzter Gesamtaufwand:** 12-16h für alle Gaps
