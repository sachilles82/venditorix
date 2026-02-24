# ReframeLogicAgent Upgrade: Warum-Kette + Erickson'sche Nominalisierungen

**Date:** 2026-02-24
**Status:** Approved
**Scope:** Paket A — ReframeLogicAgent.php Upgrade (Schritt 2 + Erickson)

## Problem

Die KI neigt im C-Teil (Volksglaubenssatz/Marktwahrheit) zum "Werbe-Modus" — sie schleicht sich in Pitch-Sprache ("weil wir die Besten sind") statt echte Naturgesetze zu formulieren. Der ReframeLogicAgent liefert die `positive_reframe_logic`, die als Kompass für den C-Teil im Stage01WarmUpAgent dient. Wenn dieser Kompass bereits in Richtung "Werbe-Modus" zeigt, produziert die gesamte Pipeline Schleimer-Texte.

## Ansatz: Schema-Erweiterung mit Abwärtskompatibilität (Ansatz 2)

Wir erweitern das JSON-Schema um 3 "Denkzwang-Felder" (`belief_kern`, `gegenteil`, `naturgesetz_prinzip`). Diese erzwingen den Chain-of-Thought über Structured Output — die KI MUSS die 3 Felder befüllen, bevor sie `suggestion` generiert. Die Consumer lesen weiterhin nur `suggestion`.

### Warum nicht Prompt-Only (Ansatz 1)?
Ohne Schema-Zwang kann die KI die Warum-Kette überspringen. Das Schema ist unsere "digitale Daumenschraube".

### Warum nicht StageAgent-Methode (Ansatz 3)?
Der ReframeLogicAgent hat einen eigenen Lifecycle — er wird vor der Stage-Generierung aufgerufen und produziert Daten, die in der DB landen. Kein Stage-Pattern.

## Design

### 1. Instructions (System-Prompt)

Drei neue Sektionen im Prompt:

**Warum-Kette (3 Schritte):**
1. BELIEF benennen → Kern-Schmerz in 1-3 Wörtern
2. GEGENTEIL definieren → Als Zustand, nicht als Werbeversprechen
3. NATURGESETZ ableiten → "Welches übergeordnete Prinzip der Wirtschaft macht dieses Gegenteil wahr?"

**Dreifach-Zustimmungstest:**
"Würde ein WETTBEWERBER, ein KUNDE und ein UNBETEILIGTER diesem Satz gleichermassen zustimmen?"

**Erickson'sche Nominalisierungen:**
- Verboten: Konkrete Zahlen, Features, "Wir"-Bezug, Pitch-Sprache
- Gefordert: "Leere Gefäße" — Handlungsfähigkeit, Souveränität, Planungssicherheit, Klarheit
- Mapping: Geld→Werthaltigkeit, Zeit→Klarheit, Vertrauen→Transparenz, Qualität→Nachhaltiger Nutzen

### 2. Schema (Structured Output)

| Feld | Zweck | Consumer nutzt es? |
|------|-------|--------------------|
| `belief_kern` | Schritt 1: Kern-Schmerz in 1-3 Wörtern | Nein (fire & forget) |
| `gegenteil` | Schritt 2: Gegenteil als Zustand | Nein (fire & forget) |
| `naturgesetz_prinzip` | Schritt 3: Übergeordnetes Wirtschaftsprinzip | Nein (fire & forget) |
| `suggestion` | Endergebnis: Max 30 Wörter, Naturgesetz-Qualität | **Ja** |

### 3. Few-Shot-Beispiele (3 Ebenen)

**Beispiel 1: Umwelt-Ebene (Geld/Motiv)**
- Belief: "Verkäufer wollen nur mein Bestes – mein Geld."
- belief_kern: "EIGENNUTZ"
- gegenteil: "Beidseitiger wirtschaftlicher Mehrwert"
- naturgesetz_prinzip: "Das Gesetz der wertstiftenden Zusammenarbeit"
- suggestion: "...denn am Ende basiert jede dauerhafte Geschäftsbeziehung auf dem Prinzip des gemeinsamen Mehrwerts, nicht wahr?"

**Beispiel 2: Prozess-Ebene (Zeit/Chaos)**
- Belief: "Die Einführung neuer Software endet immer im Chaos und kostet Zeit."
- belief_kern: "KONTROLLVERLUST"
- gegenteil: "Operative Kontinuität und Sicherheit"
- naturgesetz_prinzip: "Das Prinzip der Handlungsfähigkeit durch Struktur"
- suggestion: "...weil echte operative Souveränität bedeutet, dass eine Veränderung im System die tägliche Handlungsfähigkeit zu keinem Zeitpunkt einschränken darf."

**Beispiel 3: Identitäts-Ebene (Fähigkeit/Werte)**
- Belief: "Das ist mir alles zu modern und kompliziert, das verstehe ich sowieso nicht."
- belief_kern: "SELBSTBILD / KOMPLEXITÄT"
- gegenteil: "Intuitive Klarheit und Beherrschbarkeit"
- naturgesetz_prinzip: "Das Gesetz der Reduktion auf das Wesentliche"
- suggestion: "...denn wahre Klarheit im Prozess entsteht erst dann, wenn die Komplexität der Technik den Blick auf das eigentliche Ergebnis nicht mehr verstellt, stimmt's?"

### 4. Consumer-Anpassung

Keine. Alle 3 Consumer lesen weiterhin nur `$response['suggestion']`:
- `ScriptOrchestratorAgent::enrichBeliefsWithReframeLogic()` → speichert `suggestion` als `positive_reframe_logic`
- `Scripts\Create::suggestReframeLogic()` → zeigt `suggestion` im UI
- `Benchmarks\ScenarioForm::suggestReframeLogic()` → zeigt `suggestion` im UI

### 5. Tests

Anpassungen an `tests/Feature/Ai/ReframeLogicAgentTest.php`:
- Schema-Test: Prüfe 4 Felder (belief_kern, gegenteil, naturgesetz_prinzip, suggestion)
- Instructions: Warum-Kette, Dreifach-Zustimmungstest, Erickson-Nominalisierungen
- Few-Shots: 3 Beispiele mit vollständiger Warum-Kette, Message-Count = 7
- Bestehende Tests anpassen an neue Prompt-Inhalte

## Betroffene Dateien

| Datei | Änderung |
|-------|----------|
| `app/Ai/Agents/ReframeLogicAgent.php` | Instructions + Schema + Few-Shots |
| `tests/Feature/Ai/ReframeLogicAgentTest.php` | Tests anpassen + neue Tests |

## Nicht betroffen (bewusst)

- `app/Ai/Agents/ScriptOrchestratorAgent.php` — keine Änderung
- `app/Livewire/Scripts/Create.php` — keine Änderung
- `app/Livewire/Benchmarks/ScenarioForm.php` — keine Änderung
- Datenbank — keine Migration
